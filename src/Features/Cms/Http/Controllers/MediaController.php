<?php

namespace Ssdev\Headless\Features\Cms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Ssdev\Headless\Features\Cms\Http\CmsAbilities;
use Ssdev\Headless\Features\Cms\Http\Requests\ListMediaRequest;
use Ssdev\Headless\Features\Cms\Http\Requests\UpdateMediaRequest;
use Ssdev\Headless\Features\Cms\Http\Requests\UploadMediaRequest;
use Ssdev\Headless\Features\Cms\Http\Resources\MediaResource;
use Ssdev\Headless\Features\Cms\MediaLibrary;
use Ssdev\Headless\Features\Cms\MediaRepository;
use Ssdev\Headless\Features\Cms\MediaService;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class MediaController
{
    public function __construct(
        private MediaRepository $media,
        private MediaLibrary $library,
        private MediaService $service,
    ) {}

    public function index(ListMediaRequest $request): Response
    {
        $media = $this->media->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Cms/Media/Index', [
            'media' => MediaResource::collection($media)->response()->getData(true),
            'filters' => $request->filters(),
            'can' => CmsAbilities::of($request),
            'upload' => $this->library->limits(),
            'indexUrl' => route('headless.cms.media.index'),
        ]);
    }

    /**
     * For choosing an image while writing.
     */
    public function options(ListMediaRequest $request): JsonResponse
    {
        return MediaResource::collection($this->media->paginate([...$request->criteria(), $request->order()], $request->perPage()))->response();
    }

    public function store(UploadMediaRequest $request): RedirectResponse
    {
        $this->library->add($request->file('image'), $request->validated('alt'));

        return back()->with(Flash::SUCCESS, __('headless::cms.media.created'));
    }

    public function update(UpdateMediaRequest $request, string $media): RedirectResponse
    {
        $this->media->findOrFail($media)->update(['alt' => $request->alt()]);

        return back()->with(Flash::SUCCESS, __('headless::cms.media.updated'));
    }

    public function destroy(string $media): RedirectResponse
    {
        $this->service->delete($this->media->findOrFail($media));

        return back()->with(Flash::SUCCESS, __('headless::cms.media.deleted'));
    }
}
