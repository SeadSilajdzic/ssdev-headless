<?php

namespace Ssdev\Headless\Support\Images;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use RuntimeException;
use Ssdev\Headless\Support\Isolation;

/**
 * Uploaded images on the disk and within the limits one feature has in its config.
 */
abstract class ImageStore
{
    public function __construct(
        private Factory $storage,
        private Repository $config,
        private Isolation $isolation,
    ) {}

    /**
     * Config key that holds disk, directory, max_kilobytes, max_dimension and mimes.
     */
    abstract protected function settings(): string;

    public function store(UploadedFile $file): string
    {
        // store() names the file after a random hash and the extension guessed from its content.
        $path = $file->store($this->isolation->path((string) $this->setting('directory')), $this->diskName());

        if ($path === false) {
            throw new RuntimeException('The image could not be stored.');
        }

        return $path;
    }

    /**
     * @param  list<string>  $paths
     */
    public function discard(array $paths): void
    {
        $this->disk()->delete($paths);
    }

    public function urlOf(string $path): string
    {
        return $this->disk()->url($path);
    }

    /**
     * File::image() excludes SVG and checks the real content type; the dimensions rule reads the image itself.
     *
     * @return list<mixed>
     */
    public function rules(): array
    {
        $maxDimension = (int) $this->setting('max_dimension');

        return [
            'required',
            File::image()->types($this->mimes())->max($this->maxKilobytes()),
            Rule::dimensions()->maxWidth($maxDimension)->maxHeight($maxDimension),
        ];
    }

    /**
     * @return array{accept: list<string>, maxKilobytes: int}
     */
    public function limits(): array
    {
        return [
            'accept' => array_map(fn (string $extension) => '.'.$extension, $this->mimes()),
            'maxKilobytes' => $this->maxKilobytes(),
        ];
    }

    /**
     * @return list<string>
     */
    private function mimes(): array
    {
        return array_values((array) $this->setting('mimes'));
    }

    private function maxKilobytes(): int
    {
        return (int) $this->setting('max_kilobytes');
    }

    private function disk(): Filesystem
    {
        return $this->storage->disk($this->diskName());
    }

    private function diskName(): string
    {
        return (string) $this->setting('disk');
    }

    private function setting(string $key): mixed
    {
        return $this->config->get("{$this->settings()}.{$key}");
    }
}
