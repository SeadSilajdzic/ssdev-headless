<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\ConnectionInterface;
use Ssdev\Headless\Support\Records\UniqueSlug;

final class ProductService
{
    public function __construct(
        private ProductImages $images,
        private UniqueSlug $slugs,
        private ConnectionInterface $database,
    ) {}

    /**
     * @param  array<string, mixed>  $fields
     * @param  list<array<string, mixed>>  $variants  without "stock" an existing variant keeps the number it has now
     */
    public function save(Product $product, array $fields, array $variants): Product
    {
        return $this->database->transaction(function () use ($product, $fields, $variants): Product {
            // Without an address the product keeps the one it has, as customers may have saved it.
            $address = $fields['slug'] ?? $product->slug ?? $fields['name'];
            $product->fill([...$fields, 'slug' => $this->slugs->make(Product::class, $address, 'product', $product->id)]);
            $product->save();
            $this->saveVariants($product, $variants);

            return $product;
        });
    }

    public function delete(Product $product): void
    {
        $paths = $product->images->pluck('path')->all();

        $this->database->transaction(function () use ($product): void {
            // Explicit, so it does not depend on the database enforcing the foreign keys.
            OrderLine::query()->whereIn('variant_id', $product->variants->modelKeys())->update(['variant_id' => null]);
            $product->variants()->delete();
            $product->images()->delete();
            $product->delete();
        });

        $this->images->discard($paths);
    }

    /**
     * @param  list<array<string, mixed>>  $variants
     */
    private function saveVariants(Product $product, array $variants): void
    {
        $existing = $product->variants()->get()->keyBy('id');
        $kept = [];

        foreach ($variants as $position => $fields) {
            $variant = $existing->get($fields['id'] ?? 0) ?? new Variant;
            $variant->fill([...$fields, 'position' => $position + 1]);
            $product->variants()->save($variant);
            $kept[] = $variant->id;
        }

        $removed = array_diff($existing->modelKeys(), $kept);
        OrderLine::query()->whereIn('variant_id', $removed)->update(['variant_id' => null]);
        $product->variants()->whereKey($removed)->delete();
    }
}
