<?php

namespace Ssdev\Headless\Features\Shop\Listeners;

use Ssdev\Headless\Features\Shop\Category;
use Ssdev\Headless\Features\Shop\Image;
use Ssdev\Headless\Features\Shop\Order;
use Ssdev\Headless\Features\Shop\OrderLine;
use Ssdev\Headless\Features\Shop\Product;
use Ssdev\Headless\Features\Shop\ShippingMethod;
use Ssdev\Headless\Features\Shop\Variant;
use Ssdev\Headless\Features\Tenancy\Events\TenantDeleting;

/**
 * Runs inside the tenant being deleted, so the tenant scope finds only its records. The files go with the tenant's directory.
 */
final class DeleteTenantShop
{
    public function handle(TenantDeleting $event): void
    {
        foreach ([OrderLine::class, Order::class, Image::class, Variant::class, Product::class, Category::class, ShippingMethod::class] as $model) {
            $model::query()->delete();
        }
    }
}
