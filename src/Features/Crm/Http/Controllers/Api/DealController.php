<?php

namespace Ssdev\Headless\Features\Crm\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Crm\DealRepository;
use Ssdev\Headless\Features\Crm\DealService;
use Ssdev\Headless\Features\Crm\Http\Requests\ListDealsRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\MoveDealRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SaveDealRequest;
use Ssdev\Headless\Features\Crm\Http\Resources\DealResource;

final class DealController
{
    public function __construct(
        private DealRepository $deals,
        private DealService $service,
    ) {}

    public function index(ListDealsRequest $request): AnonymousResourceCollection
    {
        return DealResource::collection($this->deals->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString());
    }

    public function store(SaveDealRequest $request): JsonResponse
    {
        return DealResource::make($this->service->create($request->fields(), $request->stageId()))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(string $deal): DealResource
    {
        return DealResource::make($this->deals->findOrFail($deal));
    }

    public function update(SaveDealRequest $request, string $deal): DealResource
    {
        $this->service->update($this->deals->findOrFail($deal), $request->fields());

        return DealResource::make($this->deals->findOrFail($deal));
    }

    public function move(MoveDealRequest $request, string $deal): DealResource
    {
        return DealResource::make($this->service->move($request->user(), $this->deals->findOrFail($deal), $request->stageId()));
    }

    public function destroy(string $deal): Response
    {
        $this->service->delete($this->deals->findOrFail($deal));

        return response()->noContent();
    }
}
