<?php

namespace Ssdev\Headless\Navigation;

enum NavigationGroup: string
{
    case Main = 'main';
    case Crm = 'crm';
    case Booking = 'booking';
    case Account = 'account';
    case Administration = 'administration';
}
