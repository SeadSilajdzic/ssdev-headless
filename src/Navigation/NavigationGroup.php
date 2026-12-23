<?php

namespace Ssdev\Headless\Navigation;

enum NavigationGroup: string
{
    case Main = 'main';
    case Crm = 'crm';
    case Booking = 'booking';
    case Shop = 'shop';
    case Cms = 'cms';
    case Account = 'account';
    case Administration = 'administration';
}
