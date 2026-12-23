<?php

namespace Ssdev\Headless\Features\Crm\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Crm\Http\Requests\OrderStagesRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SaveStageRequest;
use Ssdev\Headless\Features\Crm\Http\Resources\StageResource;
use Ssdev\Headless\Features\Crm\StageRepository;
use Ssdev\Headless\Features\Crm\StageService;

final class StageController
{
    public function __construct(
        private StageRepository $stages,
        private StageService $service,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return StageResource::collection($this->stages->all());
    }

    public function store(SaveStageRequest $request): JsonResponse
    {
        return StageResource::make($this->service->create($request->name(), $request->type()))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(SaveStageRequest $request, string $stage): StageResource
    {
        return StageResource::make($this->service->rename($this->stages->findOrFail($stage), $request->name()));
    }

    public function reorder(OrderStagesRequest $request): AnonymousResourceCollection
    {
        $this->service->reorder($request->stageIds());

        return $this->index();
    }

    public function destroy(string $stage): Response
    {
        $this->service->delete($this->stages->findOrFail($stage));

        return response()->noContent();
    }
}
