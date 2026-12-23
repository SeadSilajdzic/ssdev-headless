<?php

namespace Ssdev\Headless\Features\Cms\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\EntryRepository;
use Ssdev\Headless\Features\Cms\EntryService;
use Ssdev\Headless\Features\Cms\EntryType;
use Ssdev\Headless\Features\Cms\Http\CmsAbilities;
use Ssdev\Headless\Features\Cms\Http\Requests\ListEntriesRequest;
use Ssdev\Headless\Features\Cms\Http\Requests\PublishEntryRequest;
use Ssdev\Headless\Features\Cms\Http\Requests\SaveEntryRequest;
use Ssdev\Headless\Features\Cms\Http\Resources\EntryResource;
use Ssdev\Headless\Features\Cms\Http\Resources\EntrySummaryResource;
use Ssdev\Headless\Features\Cms\Http\Resources\RevisionResource;

/**
 * Pages and posts are edited the same way.
 */
abstract class EntryController
{
    public function __construct(
        private EntryRepository $entries,
        private EntryService $service,
    ) {}

    abstract protected function type(): EntryType;

    public function index(ListEntriesRequest $request): AnonymousResourceCollection
    {
        return EntrySummaryResource::collection($this->entries->paginate($this->type(), [...$request->criteria(), $request->order()], $request->perPage())->withQueryString());
    }

    public function store(SaveEntryRequest $request): JsonResponse
    {
        $entry = $this->service->create($this->type(), $request->fields(), $request->user());

        return EntryResource::make($entry)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(string $entry): EntryResource
    {
        return EntryResource::make($this->find($entry));
    }

    public function update(SaveEntryRequest $request, string $entry): EntryResource
    {
        $this->service->update($this->findChangeable($request, $entry), $request->fields(), $request->user());

        return $this->show($entry);
    }

    public function publish(PublishEntryRequest $request, string $entry): EntryResource
    {
        return EntryResource::make($this->service->publish($this->find($entry), $request->publishedAt()));
    }

    public function unpublish(string $entry): EntryResource
    {
        return EntryResource::make($this->service->unpublish($this->find($entry)));
    }

    public function revisions(string $entry): AnonymousResourceCollection
    {
        return RevisionResource::collection($this->find($entry)->revisions()->with('replacedBy')->get());
    }

    public function restore(Request $request, string $entry, string $revision): EntryResource
    {
        $found = $this->findChangeable($request, $entry);

        return EntryResource::make($this->service->restore($found, $found->revisions()->findOrFail($revision), $request->user()));
    }

    public function destroy(string $entry): Response
    {
        $this->service->delete($this->find($entry));

        return response()->noContent();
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
