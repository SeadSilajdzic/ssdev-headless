<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Shop\Http\Requests\SaveShippingMethodRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\ShippingMethodResource;
use Ssdev\Headless\Features\Shop\ShippingMethod;
use Ssdev\Headless\Features\Shop\ShippingMethodRepository;

final class ShippingMethodController
{
    public function __construct(
        private ShippingMethodRepository $methods,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return ShippingMethodResource::collection($this->methods->all());
    }

    public function store(SaveShippingMethodRequest $request): JsonResponse
    {
        return ShippingMethodResource::make(ShippingMethod::query()->create($request->fields()))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(SaveShippingMethodRequest $request, string $method): ShippingMethodResource
    {
        $found = $this->methods->findOrFail($method);
        $found->update($request->fields());

        return ShippingMethodResource::make($found);
    }

    public function destroy(string $method): Response
    {
        $this->methods->findOrFail($method)->delete();

        return response()->noContent();
    }
}
