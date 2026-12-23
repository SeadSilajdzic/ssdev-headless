<?php

namespace Ssdev\Headless\Features\Crm;

enum StageType: string
{
    case Open = 'open';
    case Won = 'won';
    case Lost = 'lost';
}
