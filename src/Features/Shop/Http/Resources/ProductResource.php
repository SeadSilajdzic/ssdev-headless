<?php

namespace Ssdev\Headless\Features\Shop\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Shop\Image;
use Ssdev\Headless\Features\Shop\Product;
use Ssdev\Headless\Features\Shop\ProductImages;
use Ssdev\Headless\Features\Shop\Variant;
use Ssdev\Headless\Support\Records\ReferenceResource;

/**
 * @property Product $resource
 */
final class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            'description' => $this->resource->description,
            'category' => ReferenceResource::inline($this->resource->category),
            'is_active' => $this->resource->is_active,
            'currency' => config('headless.shop.currency'),
            'variants' => $this->resource->variants->map(fn (Variant $variant) => $variant->only(['id', 'name', 'sku', 'price', 'stock']))->all(),
            'images' => $this->resource->images->map(fn (Image $image) => ['id' => $image->id, 'url' => app(ProductImages::class)->url($image)])->all(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
