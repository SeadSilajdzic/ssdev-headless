<?php

namespace Ssdev\Headless\Features\Cms\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Cms\Http\Requests\ListMediaRequest;
use Ssdev\Headless\Features\Cms\Http\Requests\UpdateMediaRequest;
use Ssdev\Headless\Features\Cms\Http\Requests\UploadMediaRequest;
use Ssdev\Headless\Features\Cms\Http\Resources\MediaResource;
use Ssdev\Headless\Features\Cms\MediaLibrary;
use Ssdev\Headless\Features\Cms\MediaRepository;
use Ssdev\Headless\Features\Cms\MediaService;

final class MediaController
{
    public function __construct(
        private MediaRepository $media,
        private MediaLibrary $library,
        private MediaService $service,
    ) {}

    public function index(ListMediaRequest $request): AnonymousResourceCollection
    {
        return MediaResource::collection($this->media->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString());
    }

    public function store(UploadMediaRequest $request): JsonResponse
    {
        return MediaResource::make($this->library->add($request->file('image'), $request->validated('alt')))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateMediaRequest $request, string $media): MediaResource
    {
        $found = $this->media->findOrFail($media);
        $found->update(['alt' => $request->alt()]);

        return MediaResource::make($found);
    }

    public function destroy(string $media): Response
    {
        $this->service->delete($this->media->findOrFail($media));

        return response()->noContent();
    }
}
