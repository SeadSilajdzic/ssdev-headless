<?php

namespace Ssdev\Headless\Features\Shop\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Shop\Image;
use Ssdev\Headless\Features\Shop\Product;
use Ssdev\Headless\Features\Shop\ProductImages;
use Ssdev\Headless\Features\Shop\Variant;

/**
 * What customers see: whether something can be bought, but not how many are left.
 *
 * @property Product $resource
 */
final class PublicProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            'description' => $this->resource->description,
            'category' => $this->resource->category?->name,
            'currency' => config('headless.shop.currency'),
            'variants' => $this->resource->variants->map(fn (Variant $variant) => ['id' => $variant->id, 'name' => $variant->name, 'price' => $variant->price, 'in_stock' => $variant->isInStock()])->all(),
            'images' => $this->resource->images->map(fn (Image $image) => app(ProductImages::class)->url($image))->all(),
        ];
    }
}
