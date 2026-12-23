<?php

namespace Ssdev\Headless\Features\Crm;

enum ActivityType: string
{
    case Note = 'note';
    case Call = 'call';
    case Meeting = 'meeting';
    case Email = 'email';
    case Task = 'task';
}
