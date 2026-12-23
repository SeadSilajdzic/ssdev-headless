<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;

final class ProductRepository
{
    private const RELATIONS = ['category', 'variants', 'images'];

    public function __construct(private RecordPaginator $paginator) {}

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate($this->query(), $criteria, $perPage);
    }

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Product> only what customers may see
     */
    public function paginatePublic(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate($this->query()->where('is_active', true), $criteria, $perPage);
    }

    public function findOrFail(int|string $id): Product
    {
        return $this->query()->findOrFail($id);
    }

    public function findPublicOrFail(string $slug): Product
    {
        return $this->query()->where('is_active', true)->where('slug', $slug)->firstOrFail();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Variant> those customers can still buy, keyed by id
     */
    public function buyableVariants(array $ids): Collection
    {
        return Variant::query()
            ->with('product.images')
            ->whereKey($ids)
            ->whereHas('product', fn (Builder $product) => $product->where('is_active', true))
            ->orderBy('id')
            ->get()
            ->keyBy('id');
    }

    /**
     * One conditional update, so two orders at the same moment cannot sell more than there is.
     */
    public function takeFromStock(Variant $variant, int $quantity): bool
    {
        if ($variant->stock === null) {
            // Read again, as it may have been deleted or got a limited stock since the cart was priced.
            return Variant::query()->whereKey($variant->id)->whereNull('stock')->exists();
        }

        return Variant::query()->whereKey($variant->id)->where('stock', '>=', $quantity)->decrement('stock', $quantity) === 1;
    }

    public function returnToStock(int $variantId, int $quantity): void
    {
        Variant::query()->whereKey($variantId)->whereNotNull('stock')->increment('stock', $quantity);
    }

    /**
     * @return Builder<Product>
     */
    private function query(): Builder
    {
        return Product::query()->with(self::RELATIONS);
    }
}
