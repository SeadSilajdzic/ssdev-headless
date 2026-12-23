<?php

namespace Ssdev\Headless\Features\Crm\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Crm\ActivityRepository;
use Ssdev\Headless\Features\Crm\ActivityService;
use Ssdev\Headless\Features\Crm\Http\Requests\ListActivitiesRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\ListTasksRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SaveActivityRequest;
use Ssdev\Headless\Features\Crm\Http\Resources\ActivityResource;

final class ActivityController
{
    private const PAGE_NAME = 'page';

    public function __construct(
        private ActivityRepository $activities,
        private ActivityService $service,
    ) {}

    public function index(ListActivitiesRequest $request): AnonymousResourceCollection
    {
        $subject = $this->activities->subject($request->subjectType(), $request->subjectId());

        return ActivityResource::collection($this->activities->of($subject, $request->perPage(), self::PAGE_NAME)->withQueryString());
    }

    public function tasks(ListTasksRequest $request): AnonymousResourceCollection
    {
        return ActivityResource::collection($this->activities->tasks($request->criteria(), $request->perPage())->withQueryString());
    }

    public function store(SaveActivityRequest $request): JsonResponse
    {
        $subject = $this->activities->subject($request->subjectType(), $request->subjectId());

        return ActivityResource::make($this->service->add($request->user(), $subject, $request->fields()))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function complete(string $activity): ActivityResource
    {
        return ActivityResource::make($this->service->complete($this->activities->findOrFail($activity)));
    }

    public function reopen(string $activity): ActivityResource
    {
        return ActivityResource::make($this->service->reopen($this->activities->findOrFail($activity)));
    }

    public function destroy(Request $request, string $activity): Response
    {
        $this->service->delete($request->user(), $this->activities->findOrFail($activity));

        return response()->noContent();
    }
}
