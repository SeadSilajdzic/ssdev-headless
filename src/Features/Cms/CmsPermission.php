<?php

namespace Ssdev\Headless\Features\Cms;

use Ssdev\Headless\Permissions\GlobalPermission;

/**
 * Global, as the site belongs to the whole application rather than to a team.
 */
enum CmsPermission: string implements GlobalPermission
{
    case View = 'cms.view';
    case Edit = 'cms.edit';
    case Publish = 'cms.publish';
    case Delete = 'cms.delete';

    public function group(): string
    {
        return 'headless::cms.group';
    }
}
