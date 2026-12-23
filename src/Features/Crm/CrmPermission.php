<?php

namespace Ssdev\Headless\Features\Crm;

use Ssdev\Headless\Permissions\GlobalPermission;

/**
 * Global, as the records belong to the whole application rather than to a team.
 */
enum CrmPermission: string implements GlobalPermission
{
    case View = 'crm.view';
    case Edit = 'crm.edit';
    case Delete = 'crm.delete';
    case Settings = 'crm.settings';

    public function group(): string
    {
        return 'headless::crm.group';
    }
}
