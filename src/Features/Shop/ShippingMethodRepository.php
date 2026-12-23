<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\Eloquent\Collection;

final class ShippingMethodRepository
{
    /**
     * @return Collection<int, ShippingMethod>
     */
    public function all(): Collection
    {
        return ShippingMethod::query()->orderBy('price')->orderBy('id')->get();
    }

    /**
     * @return Collection<int, ShippingMethod>
     */
    public function active(): Collection
    {
        return $this->all()->where('is_active', true)->values();
    }

    public function findActiveOrFail(int $id): ShippingMethod
    {
        return ShippingMethod::query()->where('is_active', true)->findOrFail($id);
    }

    public function findOrFail(int|string $id): ShippingMethod
    {
        return ShippingMethod::query()->findOrFail($id);
    }
}
