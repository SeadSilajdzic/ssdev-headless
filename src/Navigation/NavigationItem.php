<?php

namespace Ssdev\Headless\Navigation;

final class NavigationItem
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $route,
        public readonly string $icon,
        public readonly NavigationGroup $group,
        public readonly ?string $permission = null,
        public readonly int $order = 0,
        // Route name prefix of the item's other pages, for an item whose own route is only one of them.
        public readonly ?string $section = null,
    ) {}
}
