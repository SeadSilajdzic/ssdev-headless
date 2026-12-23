<?php

namespace Ssdev\Headless\Features\Cms\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Cms\CmsPermission;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\EntryRepository;
use Ssdev\Headless\Features\Cms\EntryStatus;
use Ssdev\Headless\Features\Cms\EntryType;
use Ssdev\Headless\Features\Cms\Http\Requests\BrowsePostsRequest;
use Ssdev\Headless\Features\Cms\Http\Resources\PublicEntryResource;
use Ssdev\Headless\Features\Cms\Http\Resources\PublicEntrySummaryResource;
use Ssdev\Headless\Http\Inertia\HeadlessPage;

/**
 * The site as visitors see it, who need no account.
 */
final class SiteController
{
    public function __construct(
        private EntryRepository $entries,
    ) {}

    public function blog(BrowsePostsRequest $request): Response
    {
        return HeadlessPage::render('Cms/Public/Blog', [
            ...$this->menu(),
            'posts' => PublicEntrySummaryResource::collection($this->entries->paginatePublished(EntryType::Post, $request->perPage())->withQueryString())->response()->getData(true),
        ]);
    }

    public function post(Request $request, string $slug): Response
    {
        return $this->show($request, EntryType::Post, $slug);
    }

    public function page(Request $request, string $slug): Response
    {
        return $this->show($request, EntryType::Page, $slug);
    }

    private function show(Request $request, EntryType $type, string $slug): Response
    {
        $entry = $this->entries->findBySlugOrFail($type, $slug);
        $isPublic = $entry->status() === EntryStatus::Published;

        // Whoever works on the site sees an unpublished entry here as a preview; for everyone else it does not exist.
        abort_unless($isPublic || $request->user()?->can(CmsPermission::View->value), 404);

        return HeadlessPage::render('Cms/Public/Show', [
            ...$this->menu(),
            'type' => $type->value,
            'entry' => PublicEntryResource::make($entry)->resolve($request),
            'isPreview' => ! $isPublic,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function menu(): array
    {
        return [
            'menu' => $this->entries->menu()->map(fn (Entry $page) => ['title' => $page->title, 'url' => route('headless.cms.public.pages.show', $page->slug)])->all(),
            'blogUrl' => route('headless.cms.public.blog'),
        ];
    }
}
