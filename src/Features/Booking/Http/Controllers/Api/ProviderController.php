<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Booking\Http\Requests\ListByNameRequest;
use Ssdev\Headless\Features\Booking\Http\Requests\SaveProviderRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\ProviderResource;
use Ssdev\Headless\Features\Booking\Provider;
use Ssdev\Headless\Features\Booking\ProviderRepository;
use Ssdev\Headless\Features\Booking\ProviderService;

final class ProviderController
{
    public function __construct(
        private ProviderRepository $providers,
        private ProviderService $service,
    ) {}

    public function index(ListByNameRequest $request): AnonymousResourceCollection
    {
        return ProviderResource::collection($this->providers->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString());
    }

    public function store(SaveProviderRequest $request): JsonResponse
    {
        $provider = $this->service->save(new Provider, $request->fields(), $request->serviceIds(), $request->hours());

        return ProviderResource::make($this->providers->findOrFail($provider->id))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(string $provider): ProviderResource
    {
        return ProviderResource::make($this->providers->findOrFail($provider));
    }

    public function update(SaveProviderRequest $request, string $provider): ProviderResource
    {
        $this->service->save($this->providers->findOrFail($provider), $request->fields(), $request->serviceIds(), $request->hours());

        return ProviderResource::make($this->providers->findOrFail($provider));
    }

    public function destroy(string $provider): Response
    {
        $this->service->delete($this->providers->findOrFail($provider));

        return response()->noContent();
    }
}
