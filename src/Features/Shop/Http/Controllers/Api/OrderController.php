<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers\Api;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Ssdev\Headless\Features\Shop\Http\Requests\ChangeOrderStatusRequest;
use Ssdev\Headless\Features\Shop\Http\Requests\ListOrdersRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\OrderResource;
use Ssdev\Headless\Features\Shop\OrderRepository;
use Ssdev\Headless\Features\Shop\OrderService;

final class OrderController
{
    public function __construct(
        private OrderRepository $orders,
        private OrderService $service,
    ) {}

    public function index(ListOrdersRequest $request): AnonymousResourceCollection
    {
        return OrderResource::collection($this->orders->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString());
    }

    public function show(string $order): OrderResource
    {
        return OrderResource::make($this->orders->findOrFail($order));
    }

    public function changeStatus(ChangeOrderStatusRequest $request, string $order): OrderResource
    {
        return OrderResource::make($this->service->changeStatus($this->orders->findOrFail($order), $request->status()));
    }

    public function markPaid(string $order): OrderResource
    {
        return OrderResource::make($this->service->markPaid($this->orders->findOrFail($order)));
    }

    public function markUnpaid(string $order): OrderResource
    {
        return OrderResource::make($this->service->markUnpaid($this->orders->findOrFail($order)));
    }
}
