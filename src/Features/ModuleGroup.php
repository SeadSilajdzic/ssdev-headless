<?php

namespace Ssdev\Headless\Features;

enum ModuleGroup: string
{
    case Access = 'access';
    case Organization = 'organization';
    case Systems = 'systems';

    public function label(): string
    {
        return match ($this) {
            self::Access => 'Accounts and access',
            self::Organization => 'Teams and tenants',
            self::Systems => 'Ready-made systems',
        };
    }
}
