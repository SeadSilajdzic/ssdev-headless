<?php

namespace Ssdev\Headless\Features\Booking\Http;

use Illuminate\Http\Request;
use Ssdev\Headless\Features\Booking\BookingPermission;

/**
 * What the signed-in person may do on the staff pages.
 */
final class BookingAbilities
{
    /**
     * @return array{edit: bool, delete: bool}
     */
    public static function of(Request $request): array
    {
        return [
            'edit' => (bool) $request->user()?->can(BookingPermission::Edit->value),
            'delete' => (bool) $request->user()?->can(BookingPermission::Delete->value),
        ];
    }
}
