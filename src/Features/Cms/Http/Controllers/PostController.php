<?php

namespace Ssdev\Headless\Features\Cms\Http\Controllers;

use Ssdev\Headless\Features\Cms\EntryType;

final class PostController extends EntryController
{
    protected function type(): EntryType
    {
        return EntryType::Post;
    }

    protected function section(): string
    {
        return 'posts';
    }

    protected function publicRoute(): string
    {
        return 'headless.cms.public.posts.show';
    }
}
