<?php

namespace Ssdev\Headless\Features\Users;

use Ssdev\Headless\Permissions\GlobalPermission;

enum UserPermission: string implements GlobalPermission
{
    case View = 'users.view';
    case Create = 'users.create';
    case Update = 'users.update';
    case Block = 'users.block';
    case Delete = 'users.delete';
    case Impersonate = 'users.impersonate';

    public function group(): string
    {
        return 'headless::users.group';
    }
}
