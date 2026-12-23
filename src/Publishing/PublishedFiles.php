<?php

namespace Ssdev\Headless\Publishing;

use Ssdev\Headless\Installation\ProjectFiles;

/**
 * Remembers which package version of a file each published copy started from, so a later change in the package can be
 * reported: a copy no longer receives it.
 */
final class PublishedFiles
{
    public const DIRECTORY = 'resources/js/vendor/headless';

    public const MANIFEST = self::DIRECTORY.'/published.json';

    private const HASH = 'sha256';

    public function __construct(
        private ProjectFiles $files,
        private string $packageDirectory,
    ) {}

    public function publish(string $path): void
    {
        $this->files->put($this->projectPath($path), (string) file_get_contents($this->packagePath($path)));
        $this->markReviewed($path);
    }

    public function isPublished(string $path): bool
    {
        return $this->files->exists($this->projectPath($path));
    }

    /**
     * Records that the copy is up to date with the file the package ships now.
     */
    public function markReviewed(string $path): void
    {
        $manifest = $this->manifest();
        $hash = $this->packageHash($path);

        if ($hash === null) {
            unset($manifest[$path]);
        } else {
            $manifest[$path] = $hash;
        }

        ksort($manifest);
        $this->files->putJson(self::MANIFEST, $manifest);
    }

    /**
     * Files the application added itself, which never came from the package, are left out.
     *
     * @return array<string, PublishedFileStatus> path inside resources/js => status
     */
    public function statuses(): array
    {
        $manifest = $this->manifest();
        $statuses = [];

        foreach ($this->files->filesIn(self::DIRECTORY) as $file) {
            $path = substr($file, strlen(self::DIRECTORY) + 1);
            $status = $file === self::MANIFEST ? null : $this->status($path, $manifest[$path] ?? null);

            if ($status !== null) {
                $statuses[$path] = $status;
            }
        }

        ksort($statuses);

        return $statuses;
    }

    /**
     * @return list<string>
     */
    public function needingReview(): array
    {
        return array_keys(array_filter($this->statuses(), fn (PublishedFileStatus $status) => $status->needsReview()));
    }

    public function packagePath(string $path): string
    {
        return $this->packageDirectory.'/'.$path;
    }

    public function projectPath(string $path): string
    {
        return self::DIRECTORY.'/'.$path;
    }

    private function status(string $path, ?string $recordedHash): ?PublishedFileStatus
    {
        $packageHash = $this->packageHash($path);

        if ($packageHash === null) {
            return $recordedHash === null ? null : PublishedFileStatus::Removed;
        }

        if ($recordedHash === $packageHash || $this->hash($this->files->get($this->projectPath($path))) === $packageHash) {
            return PublishedFileStatus::Current;
        }

        return $recordedHash === null ? PublishedFileStatus::Unrecorded : PublishedFileStatus::Outdated;
    }

    private function packageHash(string $path): ?string
    {
        $file = $this->packagePath($path);

        return is_file($file) ? $this->hash((string) file_get_contents($file)) : null;
    }

    private function hash(string $contents): string
    {
        // Git may check a file out with other line endings, which is no change.
        return hash(self::HASH, str_replace("\r\n", "\n", $contents));
    }

    /**
     * @return array<string, string>
     */
    private function manifest(): array
    {
        return $this->files->exists(self::MANIFEST) ? $this->files->getJson(self::MANIFEST) : [];
    }
}
