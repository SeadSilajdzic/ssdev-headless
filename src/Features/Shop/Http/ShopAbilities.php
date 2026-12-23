<?php

namespace Ssdev\Headless\Features\Shop\Http;

use Illuminate\Http\Request;
use Ssdev\Headless\Features\Shop\ShopPermission;

/**
 * What the signed-in person may do on the staff pages.
 */
final class ShopAbilities
{
    /**
     * @return array{edit: bool}
     */
    public static function of(Request $request): array
    {
        return ['edit' => (bool) $request->user()?->can(ShopPermission::Edit->value)];
    }
}
