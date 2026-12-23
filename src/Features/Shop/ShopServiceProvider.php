<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureRegistry;
use Ssdev\Headless\Features\Shop\Events\OrderPlaced;
use Ssdev\Headless\Features\Shop\Events\OrderStatusChanged;
use Ssdev\Headless\Features\Shop\Listeners\DeleteTenantShop;
use Ssdev\Headless\Features\Shop\Listeners\SendOrderEmails;
use Ssdev\Headless\Features\Tenancy\Events\TenantDeleting;
use Ssdev\Headless\Features\Tenancy\TenantModels;
use Ssdev\Headless\Navigation\NavigationGroup;
use Ssdev\Headless\Navigation\NavigationItem;
use Ssdev\Headless\Navigation\NavigationRegistry;
use Ssdev\Headless\Routing\PackageRoutes;
use Ssdev\Headless\Support\PublicFormLimit;

final class ShopServiceProvider extends ServiceProvider
{
    public const RATE_LIMIT = 'headless.orders';

    private const TENANT_MODELS = [Category::class, Product::class, Variant::class, Image::class, ShippingMethod::class, Order::class, OrderLine::class];

    public function boot(Dispatcher $events, FeatureRegistry $features, NavigationRegistry $navigation, PublicFormLimit $formLimit): void
    {
        if ($features->isEnabled(Feature::Tenancy->value)) {
            foreach (self::TENANT_MODELS as $model) {
                TenantModels::scope($model);
            }

            $events->listen(TenantDeleting::class, DeleteTenantShop::class);
        }

        $events->listen(OrderPlaced::class, [SendOrderEmails::class, 'placed']);
        $events->listen(OrderStatusChanged::class, [SendOrderEmails::class, 'statusChanged']);

        $formLimit->register(self::RATE_LIMIT, 'orders', 'email');

        PackageRoutes::web(__DIR__.'/../../../routes/shop.php');
        PackageRoutes::api(__DIR__.'/../../../routes/shop-api.php');

        if (config('headless.shop.public')) {
            PackageRoutes::web(__DIR__.'/../../../routes/shop-public.php');
            PackageRoutes::api(__DIR__.'/../../../routes/shop-public-api.php');
        }

        $this->addNavigation($navigation);
    }

    private function addNavigation(NavigationRegistry $navigation): void
    {
        $items = [
            'orders' => ['shopping-bag', ShopPermission::Orders],
            'products' => ['package', ShopPermission::View],
            'categories' => ['tag', ShopPermission::Edit],
            'shipping' => ['truck', ShopPermission::Settings],
        ];

        foreach ($items as $key => [$icon, $permission]) {
            $navigation->add(new NavigationItem("shop-{$key}", "headless::shop.navigation.{$key}", "headless.shop.{$key}.index", $icon, NavigationGroup::Shop, permission: $permission->value, section: "headless.shop.{$key}"));
        }
    }
}
