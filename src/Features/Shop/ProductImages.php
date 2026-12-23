<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Ssdev\Headless\Support\Isolation;

final class ProductImages
{
    public const MAX_IMAGES = 10;

    public function __construct(
        private Factory $storage,
        private Repository $config,
        private Isolation $isolation,
    ) {}

    public function add(Product $product, UploadedFile $file): Image
    {
        if ($product->images()->count() >= self::MAX_IMAGES) {
            throw ValidationException::withMessages(['image' => __('headless::shop.products.errors.image_limit', ['max' => self::MAX_IMAGES])]);
        }

        // store() names the file after a random hash and the extension guessed from its content.
        $path = $file->store($this->isolation->path($this->setting('directory')), $this->setting('disk'));

        if ($path === false) {
            throw new RuntimeException('The image could not be stored.');
        }

        return $product->images()->create(['path' => $path, 'position' => (int) $product->images()->max('position') + 1]);
    }

    public function makeFirst(Product $product, Image $image): void
    {
        $image->update(['position' => 0]);

        foreach ($product->images()->get() as $index => $ordered) {
            $ordered->update(['position' => $index + 1]);
        }
    }

    public function remove(Image $image): void
    {
        $image->delete();
        $this->discard([$image->path]);
    }

    /**
     * @param  list<string>  $paths
     */
    public function discard(array $paths): void
    {
        $this->disk()->delete($paths);
    }

    public function url(Image $image): string
    {
        return $this->disk()->url($image->path);
    }

    /**
     * @return array{accept: list<string>, maxKilobytes: int, max: int}
     */
    public function constraints(): array
    {
        return [
            'accept' => array_map(fn (string $extension) => '.'.$extension, $this->mimes()),
            'maxKilobytes' => $this->maxKilobytes(),
            'max' => self::MAX_IMAGES,
        ];
    }

    /**
     * @return list<string>
     */
    public function mimes(): array
    {
        return array_values($this->config->get('headless.shop.images.mimes', []));
    }

    public function maxKilobytes(): int
    {
        return (int) $this->config->get('headless.shop.images.max_kilobytes');
    }

    public function maxDimension(): int
    {
        return (int) $this->config->get('headless.shop.images.max_dimension');
    }

    private function disk(): Filesystem
    {
        return $this->storage->disk($this->setting('disk'));
    }

    private function setting(string $key): string
    {
        return (string) $this->config->get("headless.shop.images.{$key}");
    }
}
