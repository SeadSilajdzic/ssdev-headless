<?php

namespace Ssdev\Headless\Features\Cms\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\EntryRepository;
use Ssdev\Headless\Features\Cms\EntryType;
use Ssdev\Headless\Features\Cms\Http\Requests\BrowsePostsRequest;
use Ssdev\Headless\Features\Cms\Http\Resources\PublicEntryResource;
use Ssdev\Headless\Features\Cms\Http\Resources\PublicEntrySummaryResource;

final class SiteController
{
    public function __construct(
        private EntryRepository $entries,
    ) {}

    public function posts(BrowsePostsRequest $request): AnonymousResourceCollection
    {
        return PublicEntrySummaryResource::collection($this->entries->paginatePublished(EntryType::Post, $request->perPage())->withQueryString());
    }

    public function post(string $slug): PublicEntryResource
    {
        return PublicEntryResource::make($this->entries->findPublishedOrFail(EntryType::Post, $slug));
    }

    public function page(string $slug): PublicEntryResource
    {
        return PublicEntryResource::make($this->entries->findPublishedOrFail(EntryType::Page, $slug));
    }

    public function menu(): JsonResponse
    {
        return response()->json(['data' => $this->entries->menu()->map(fn (Entry $page) => $page->only(['title', 'slug']))->all()]);
    }
}
