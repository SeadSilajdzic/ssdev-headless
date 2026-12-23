<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\ConnectionInterface;

final class CategoryService
{
    public function __construct(
        private Slugs $slugs,
        private ConnectionInterface $database,
    ) {}

    public function save(Category $category, string $name): Category
    {
        $category->name = $name;
        // An existing address stays, as customers may have saved it.
        $category->slug ??= $this->slugs->unique(Category::class, $name, 'category');
        $category->save();

        return $category;
    }

    public function delete(Category $category): void
    {
        $this->database->transaction(function () use ($category): void {
            $category->products()->update(['category_id' => null]);
            $category->delete();
        });
    }
}
