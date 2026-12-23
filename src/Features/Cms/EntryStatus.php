<?php

namespace Ssdev\Headless\Features\Cms;

enum EntryStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
}
