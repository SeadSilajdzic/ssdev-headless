<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Booking\Http\Requests\ListByNameRequest;
use Ssdev\Headless\Features\Booking\Http\Requests\SaveServiceRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\ServiceResource;
use Ssdev\Headless\Features\Booking\ServiceCatalogService;
use Ssdev\Headless\Features\Booking\ServiceRepository;

final class ServiceController
{
    public function __construct(
        private ServiceRepository $services,
        private ServiceCatalogService $service,
    ) {}

    public function index(ListByNameRequest $request): AnonymousResourceCollection
    {
        return ServiceResource::collection($this->services->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString());
    }

    public function store(SaveServiceRequest $request): JsonResponse
    {
        return ServiceResource::make($this->service->create($request->fields())->refresh())->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(string $service): ServiceResource
    {
        return ServiceResource::make($this->services->findOrFail($service));
    }

    public function update(SaveServiceRequest $request, string $service): ServiceResource
    {
        return ServiceResource::make($this->service->update($this->services->findOrFail($service), $request->fields()));
    }

    public function destroy(string $service): Response
    {
        $this->service->delete($this->services->findOrFail($service));

        return response()->noContent();
    }
}
