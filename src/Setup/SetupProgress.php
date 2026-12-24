<?php

namespace Ssdev\Headless\Setup;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;

/**
 * What the background process reports and the page reads. The process holds a file lock while it lives,
 * so a crash is noticed without waiting for a timeout.
 */
final class SetupProgress
{
    private const START_SECONDS = 30;

    private const LOG_BYTES = 6000;

    /** @var resource|null */
    private $lock = null;

    public function __construct(private string $directory, private Filesystem $files) {}

    /**
     * @param  list<string>  $features
     */
    public function reserve(array $features): bool
    {
        if ($this->current()['status'] === SetupStatus::Running->value || ! $this->acquire(LOCK_EX | LOCK_NB)) {
            return false;
        }

        $this->files->delete($this->logPath());
        $this->write([...$this->idle(), 'status' => SetupStatus::Running->value, 'features' => $features, 'reserved_at' => Carbon::now()->getTimestamp()]);
        $this->release();

        return true;
    }

    /**
     * @param  list<string>  $features
     */
    public function begin(array $features): void
    {
        $this->acquire(LOCK_EX);
        $this->write([...$this->idle(), 'status' => SetupStatus::Running->value, 'features' => $features]);
    }

    public function enter(SetupPhase $phase): void
    {
        $this->update(['phase' => $phase->value]);
    }

    /**
     * @param  list<string>  $manualSteps
     */
    public function finish(array $manualSteps): void
    {
        $this->update(['status' => SetupStatus::Done->value, 'manual_steps' => $manualSteps]);
        $this->release();
    }

    public function fail(string $error): void
    {
        $this->update(['status' => SetupStatus::Failed->value, 'error' => $error]);
        $this->release();
    }

    /**
     * @return array{status: string, phase: ?string, features: list<string>, manual_steps: list<string>, error: ?string, reserved_at: ?int}
     */
    public function current(): array
    {
        $state = $this->read();

        if ($state['status'] !== SetupStatus::Running->value || $this->isWorking()) {
            return $state;
        }

        // The process may have finished between reading its state and looking at its lock.
        $state = $this->read();

        if ($state['status'] !== SetupStatus::Running->value || $this->isStarting($state)) {
            return $state;
        }

        return [...$state, 'status' => SetupStatus::Failed->value, 'error' => $state['phase'] === null
            ? 'The background process did not start.'
            : 'The background process stopped before it was done.'];
    }

    public function log(): string
    {
        if (! $this->files->exists($this->logPath())) {
            return '';
        }

        $tail = substr($this->files->get($this->logPath()), -self::LOG_BYTES);
        $plain = (string) preg_replace('/\e\[[\d;?]*[A-Za-z]/', '', mb_scrub($tail, 'UTF-8'));

        return trim(str_replace("\r", '', $plain));
    }

    public function logPath(): string
    {
        return $this->directory.'/headless-setup.log';
    }

    /**
     * @param  array{phase: ?string, reserved_at: ?int}  $state
     */
    private function isStarting(array $state): bool
    {
        return $state['phase'] === null && Carbon::now()->getTimestamp() - (int) $state['reserved_at'] < self::START_SECONDS;
    }

    private function isWorking(): bool
    {
        if ($this->lock !== null) {
            return true;
        }

        if (! $this->acquire(LOCK_SH | LOCK_NB)) {
            return true;
        }

        $this->release();

        return false;
    }

    private function acquire(int $operation): bool
    {
        $this->files->ensureDirectoryExists($this->directory);
        $handle = fopen($this->directory.'/headless-setup.lock', 'c');

        if ($handle === false || ! flock($handle, $operation)) {
            return false;
        }

        $this->lock = $handle;

        return true;
    }

    private function release(): void
    {
        if ($this->lock !== null) {
            fclose($this->lock);
            $this->lock = null;
        }
    }

    /**
     * @return array{status: string, phase: ?string, features: list<string>, manual_steps: list<string>, error: ?string, reserved_at: ?int}
     */
    private function idle(): array
    {
        return ['status' => SetupStatus::Idle->value, 'phase' => null, 'features' => [], 'manual_steps' => [], 'error' => null, 'reserved_at' => null];
    }

    /**
     * @return array{status: string, phase: ?string, features: list<string>, manual_steps: list<string>, error: ?string, reserved_at: ?int}
     */
    private function read(): array
    {
        $saved = $this->files->exists($this->statePath())
            ? json_decode($this->files->get($this->statePath(), lock: true), true)
            : null;

        return [...$this->idle(), ...(is_array($saved) ? $saved : [])];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function update(array $changes): void
    {
        $this->write([...$this->read(), ...$changes]);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function write(array $state): void
    {
        $this->files->put($this->statePath(), json_encode($state, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE), lock: true);
    }

    private function statePath(): string
    {
        return $this->directory.'/headless-setup.json';
    }
}
