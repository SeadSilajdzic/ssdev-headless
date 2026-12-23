<?php

namespace Ssdev\Headless\Features\Cms\Http;

use Illuminate\Http\Request;
use Ssdev\Headless\Features\Cms\CmsPermission;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\EntryStatus;

/**
 * What the signed-in person may do on the staff pages.
 */
final class CmsAbilities
{
    /**
     * @return array{edit: bool, publish: bool, delete: bool}
     */
    public static function of(Request $request, ?Entry $entry = null): array
    {
        return [
            'edit' => $entry === null ? self::allows($request, CmsPermission::Edit) : self::mayChange($request, $entry),
            'publish' => self::allows($request, CmsPermission::Publish),
            'delete' => self::allows($request, CmsPermission::Delete),
        ];
    }

    /**
     * What visitors read, or will read on its own, changes only with the permission to publish.
     */
    public static function mayChange(Request $request, Entry $entry): bool
    {
        return self::allows($request, CmsPermission::Edit)
            && ($entry->status() === EntryStatus::Draft || self::allows($request, CmsPermission::Publish));
    }

    private static function allows(Request $request, CmsPermission $permission): bool
    {
        return (bool) $request->user()?->can($permission->value);
    }
}
