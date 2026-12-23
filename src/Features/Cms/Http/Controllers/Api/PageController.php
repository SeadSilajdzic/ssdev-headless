<?php

namespace Ssdev\Headless\Features\Cms\Http\Controllers\Api;

use Ssdev\Headless\Features\Cms\EntryType;

final class PageController extends EntryController
{
    protected function type(): EntryType
    {
        return EntryType::Page;
    }
}
