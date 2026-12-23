<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Ssdev\Headless\Support\Images\ImageStore;

final class ProductImages extends ImageStore
{
    public const MAX_IMAGES = 10;

    protected function settings(): string
    {
        return 'headless.shop.images';
    }

    public function add(Product $product, UploadedFile $file): Image
    {
        if ($product->images()->count() >= self::MAX_IMAGES) {
            throw ValidationException::withMessages(['image' => __('headless::shop.products.errors.image_limit', ['max' => self::MAX_IMAGES])]);
        }

        return $product->images()->create(['path' => $this->store($file), 'position' => (int) $product->images()->max('position') + 1]);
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

    public function url(Image $image): string
    {
        return $this->urlOf($image->path);
    }

    /**
     * @return array{accept: list<string>, maxKilobytes: int, max: int}
     */
    public function constraints(): array
    {
        return [...$this->limits(), 'max' => self::MAX_IMAGES];
    }
}
