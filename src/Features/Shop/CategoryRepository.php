<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\Eloquent\Collection;

final class CategoryRepository
{
    /**
     * @return Collection<int, Category>
     */
    public function all(): Collection
    {
        return Category::query()->withCount('products')->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Category> those with something to buy
     */
    public function public(): Collection
    {
        return Category::query()->whereHas('products', fn ($products) => $products->where('is_active', true))->orderBy('name')->get();
    }

    public function findOrFail(int|string $id): Category
    {
        return Category::query()->withCount('products')->findOrFail($id);
    }
}
