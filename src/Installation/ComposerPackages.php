<?php

namespace Ssdev\Headless\Installation;

use Illuminate\Support\Arr;
use Illuminate\Support\Composer;
use Illuminate\Support\Str;

final class ComposerPackages
{
    private const INSTALLED = 'vendor/composer/installed.json';

    public function __construct(private Composer $composer) {}

    /**
     * @param  list<string>  $packages  each as name:constraint
     */
    public function require(ProjectFiles $files, array $packages, bool $dev = false): bool
    {
        // Composer also fails when a script of the application fails after everything was installed.
        return $this->composer->setWorkingPath($files->path(''))->requirePackages($packages, $dev) || $this->areInstalled($files, $packages);
    }

    /**
     * Read from disk, because Composer's own class still describes the packages this process started with.
     *
     * @param  list<string>  $packages
     */
    private function areInstalled(ProjectFiles $files, array $packages): bool
    {
        if (! $files->exists(self::INSTALLED)) {
            return false;
        }

        $installed = Arr::pluck($files->getJson(self::INSTALLED)['packages'] ?? [], 'name');
        $names = array_map(fn (string $package) => Str::before($package, ':'), $packages);

        return array_diff($names, $installed) === [];
    }
}
