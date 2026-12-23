<?php

namespace Ssdev\Headless\Features\Cms\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\EntryRepository;
use Ssdev\Headless\Features\Cms\EntryService;
use Ssdev\Headless\Features\Cms\EntryStatus;
use Ssdev\Headless\Features\Cms\EntryType;
use Ssdev\Headless\Features\Cms\Http\CmsAbilities;
use Ssdev\Headless\Features\Cms\Http\Requests\ListEntriesRequest;
use Ssdev\Headless\Features\Cms\Http\Requests\PublishEntryRequest;
use Ssdev\Headless\Features\Cms\Http\Requests\SaveEntryRequest;
use Ssdev\Headless\Features\Cms\Http\Resources\EntryResource;
use Ssdev\Headless\Features\Cms\Http\Resources\EntrySummaryResource;
use Ssdev\Headless\Features\Cms\Http\Resources\RevisionResource;
use Ssdev\Headless\Features\Cms\MediaLibrary;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

/**
 * Pages and posts are edited the same way.
 */
abstract class EntryController
{
    public function __construct(
        private EntryRepository $entries,
        private EntryService $service,
        private MediaLibrary $library,
    ) {}

    abstract protected function type(): EntryType;

    /**
     * Name of the routes and texts of this type.
     */
    abstract protected function section(): string;

    /**
     * Name of the public route that shows one entry.
     */
    abstract protected function publicRoute(): string;

    public function index(ListEntriesRequest $request): Response
    {
        $entries = $this->entries->paginate($this->type(), [...$request->criteria(), $request->order()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Cms/Entries/Index', [
            'section' => $this->section(),
            'entries' => EntrySummaryResource::collection($entries)->response()->getData(true),
            'filters' => $request->filters(),
            'statuses' => array_column(EntryStatus::cases(), 'value'),
            'can' => CmsAbilities::of($request),
            'indexUrl' => $this->url('index'),
            'createUrl' => $this->url('create'),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form($request, null);
    }

    public function store(SaveEntryRequest $request): RedirectResponse
    {
        $entry = $this->service->create($this->type(), $request->fields(), $request->user());

        return redirect()->to($this->url('edit', $entry->id))->with(Flash::SUCCESS, __('headless::cms.entries.created'));
    }

    public function edit(Request $request, string $entry): Response
    {
        return $this->form($request, $this->find($entry));
    }

    public function update(SaveEntryRequest $request, string $entry): RedirectResponse
    {
        $this->service->update($this->findChangeable($request, $entry), $request->fields(), $request->user());

        return back()->with(Flash::SUCCESS, __('headless::cms.entries.updated'));
    }

    public function publish(PublishEntryRequest $request, string $entry): RedirectResponse
    {
        $published = $this->service->publish($this->find($entry), $request->publishedAt());

        return back()->with(Flash::SUCCESS, __("headless::cms.entries.now_{$published->status()->value}"));
    }

    public function unpublish(string $entry): RedirectResponse
    {
        $this->service->unpublish($this->find($entry));

        return back()->with(Flash::SUCCESS, __('headless::cms.entries.now_draft'));
    }

    public function restore(Request $request, string $entry, string $revision): RedirectResponse
    {
        $found = $this->findChangeable($request, $entry);
        $this->service->restore($found, $found->revisions()->findOrFail($revision), $request->user());

        return back()->with(Flash::SUCCESS, __('headless::cms.entries.restored'));
    }

    public function destroy(string $entry): RedirectResponse
    {
        $this->service->delete($this->find($entry));

        return redirect()->to($this->url('index'))->with(Flash::SUCCESS, __('headless::cms.entries.deleted'));
    }

    private function form(Request $request, ?Entry $entry): Response
    {
        return HeadlessPage::render('Cms/Entries/Edit', [
            'section' => $this->section(),
            'entry' => $entry === null ? null : EntryResource::make($entry)->resolve($request),
            'revisions' => $entry === null ? [] : RevisionResource::collection($entry->revisions()->with('replacedBy')->get(['id', 'title', 'replaced_by_id', 'created_at']))->resolve($request),
            'can' => CmsAbilities::of($request, $entry),
            'upload' => $this->library->limits(),
            'mediaUrl' => route('headless.cms.media.index'),
            'indexUrl' => $this->url('index'),
            'submitUrl' => $entry === null ? $this->url('store') : $this->url('update', $entry->id),
            'publicUrl' => $entry !== null && config('headless.cms.public') ? route($this->publicRoute(), $entry->slug) : null,
        ]);
    }

    private function url(string $action, ?int $id = null): string
    {
        return route("headless.cms.{$this->section()}.{$action}", $id);
    }

    private function find(string $id): Entry
    {
        return $this->entries->findOrFail($this->type(), $id);
    }

    private function findChangeable(Request $request, string $id): Entry
    {
        $entry = $this->find($id);
        abort_unless(CmsAbilities::mayChange($request, $entry), 403);

        return $entry;
    }
}
