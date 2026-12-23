<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Ssdev\Headless\Features\Shop\Http\Requests\SaveShippingMethodRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\ShippingMethodResource;
use Ssdev\Headless\Features\Shop\ShippingMethod;
use Ssdev\Headless\Features\Shop\ShippingMethodRepository;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class ShippingMethodController
{
    public function __construct(
        private ShippingMethodRepository $methods,
    ) {}

    public function index(): Response
    {
        return HeadlessPage::render('Shop/Shipping/Index', [
            'methods' => ShippingMethodResource::collection($this->methods->all())->resolve(),
            'currency' => config('headless.shop.currency'),
            'indexUrl' => route('headless.shop.shipping.index'),
        ]);
    }

    public function store(SaveShippingMethodRequest $request): RedirectResponse
    {
        ShippingMethod::query()->create($request->fields());

        return back()->with(Flash::SUCCESS, __('headless::shop.shipping.created'));
    }

    public function update(SaveShippingMethodRequest $request, string $method): RedirectResponse
    {
        $this->methods->findOrFail($method)->update($request->fields());

        return back()->with(Flash::SUCCESS, __('headless::shop.shipping.updated'));
    }

    public function destroy(string $method): RedirectResponse
    {
        $this->methods->findOrFail($method)->delete();

        return back()->with(Flash::SUCCESS, __('headless::shop.shipping.deleted'));
    }
}
