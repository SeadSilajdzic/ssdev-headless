<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Shop\Http\Requests\ChangeOrderStatusRequest;
use Ssdev\Headless\Features\Shop\Http\Requests\ListOrdersRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\OrderResource;
use Ssdev\Headless\Features\Shop\OrderRepository;
use Ssdev\Headless\Features\Shop\OrderService;
use Ssdev\Headless\Features\Shop\OrderStatus;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class OrderController
{
    public function __construct(
        private OrderRepository $orders,
        private OrderService $service,
    ) {}

    public function index(ListOrdersRequest $request): Response
    {
        $orders = $this->orders->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Shop/Orders/Index', [
            'orders' => OrderResource::collection($orders)->response()->getData(true),
            'filters' => $request->filters(),
            'statuses' => array_column(OrderStatus::cases(), 'value'),
            'indexUrl' => route('headless.shop.orders.index'),
        ]);
    }

    public function show(Request $request, string $order): Response
    {
        $found = $this->orders->findOrFail($order);

        return HeadlessPage::render('Shop/Orders/Show', [
            'order' => OrderResource::make($found)->resolve($request),
            'statuses' => array_column(OrderStatus::cases(), 'value'),
            'indexUrl' => route('headless.shop.orders.index'),
            'statusUrl' => route('headless.shop.orders.status.update', $found->id),
            'paymentUrl' => route('headless.shop.orders.payment.store', $found->id),
        ]);
    }

    public function changeStatus(ChangeOrderStatusRequest $request, string $order): RedirectResponse
    {
        $this->service->changeStatus($this->orders->findOrFail($order), $request->status());

        return back()->with(Flash::SUCCESS, __('headless::shop.orders.status_changed'));
    }

    public function markPaid(string $order): RedirectResponse
    {
        $this->service->markPaid($this->orders->findOrFail($order));

        return back()->with(Flash::SUCCESS, __('headless::shop.orders.marked_paid'));
    }

    public function markUnpaid(string $order): RedirectResponse
    {
        $this->service->markUnpaid($this->orders->findOrFail($order));

        return back()->with(Flash::SUCCESS, __('headless::shop.orders.marked_unpaid'));
    }
}
