<?php

namespace Ssdev\Headless\Setup;

use Ssdev\Headless\Installation\ProjectFiles;

/**
 * The files the install steps ask about before they overwrite them, so the page can ask up front.
 */
final class ReplaceableFiles
{
    private const EMPTY_SCRIPTS = ['', '//'];

    public function __construct(private ProjectFiles $files) {}

    /**
     * @return list<string>
     */
    public function all(): array
    {
        $viteIsReady = $this->files->contains('vite.config.ts', 'headless(');

        return array_keys(array_filter([
            'vite.config.ts' => $this->files->exists('vite.config.ts') && ! $viteIsReady,
            'vite.config.js' => $this->files->exists('vite.config.js') && ! $viteIsReady,
            'resources/js/app.ts' => $this->isForeign('resources/js/app.ts', 'createHeadlessApp'),
            'resources/js/app.js' => $this->replacesAppJs(),
            'app/Http/Middleware/HandleInertiaRequests.php' => $this->isForeign('app/Http/Middleware/HandleInertiaRequests.php', 'HandleHeadlessInertiaRequests'),
        ]));
    }

    private function isForeign(string $path, string $marker): bool
    {
        return $this->files->exists($path) && ! $this->files->contains($path, $marker);
    }

    private function replacesAppJs(): bool
    {
        return $this->files->exists('resources/js/app.js')
            && ! $this->files->contains('resources/js/app.ts', 'createHeadlessApp')
            && ! in_array(trim($this->files->get('resources/js/app.js')), self::EMPTY_SCRIPTS, true);
    }
}
