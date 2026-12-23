<?php

namespace Ssdev\Headless\Features\Cms\Http\Controllers;

use Ssdev\Headless\Features\Cms\EntryType;

final class PageController extends EntryController
{
    protected function type(): EntryType
    {
        return EntryType::Page;
    }

    protected function section(): string
    {
        return 'pages';
    }

    protected function publicRoute(): string
    {
        return 'headless.cms.public.pages.show';
    }
}
