<?php

namespace Ssdev\Headless\Setup;

enum SetupStatus: string
{
    case Idle = 'idle';
    case Running = 'running';
    case Done = 'done';
    case Failed = 'failed';
}
