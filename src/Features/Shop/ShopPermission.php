<?php

namespace Ssdev\Headless\Features\Shop;

use Ssdev\Headless\Permissions\GlobalPermission;

/**
 * Global, as the shop belongs to the whole application rather than to a team.
 */
enum ShopPermission: string implements GlobalPermission
{
    case View = 'shop.view';
    case Edit = 'shop.edit';
    case Orders = 'shop.orders';
    case Settings = 'shop.settings';

    public function group(): string
    {
        return 'headless::shop.group';
    }
}
