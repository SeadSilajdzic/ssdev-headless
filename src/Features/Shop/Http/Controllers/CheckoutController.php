<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Ssdev\Headless\Features\Shop\CheckoutService;
use Ssdev\Headless\Features\Shop\Http\Requests\CheckoutRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\CartResource;
use Ssdev\Headless\Features\Shop\Http\Resources\CustomerOrderResource;
use Ssdev\Headless\Features\Shop\Http\Resources\PublicShippingMethodResource;
use Ssdev\Headless\Features\Shop\OnlinePayment;
use Ssdev\Headless\Features\Shop\OrderRepository;
use Ssdev\Headless\Features\Shop\Payments\PaymentMethod;
use Ssdev\Headless\Features\Shop\Payments\PaymentMethods;
use Ssdev\Headless\Features\Shop\SessionCart;
use Ssdev\Headless\Features\Shop\ShippingMethodRepository;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Ordering without an account; the reference in the link opens the one order.
 */
final class CheckoutController
{
    public function __construct(
        private SessionCart $cart,
        private CheckoutService $checkout,
        private OrderRepository $orders,
        private ShippingMethodRepository $shipping,
        private PaymentMethods $payments,
        private OnlinePayment $onlinePayment,
    ) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $cart = $this->cart->cart();

        if ($cart->isEmpty() || $cart->isAdjusted) {
            return redirect()->route('headless.shop.public.cart.show');
        }

        return HeadlessPage::render('Shop/Public/Checkout', [
            'cart' => CartResource::make($cart)->resolve($request),
            'shippingMethods' => PublicShippingMethodResource::collection($this->shipping->active())->resolve($request),
            'paymentMethods' => array_map(fn (PaymentMethod $method) => ['key' => $method->key(), 'label' => $method->label()], $this->payments->available()),
            'cartUrl' => route('headless.shop.public.cart.show'),
            'indexUrl' => route('headless.shop.public.index'),
            'submitUrl' => route('headless.shop.public.checkout.store'),
        ]);
    }

    public function store(CheckoutRequest $request): SymfonyResponse
    {
        $order = $this->checkout->place($this->cart->cart(), $request->address(), $request->shipping($this->shipping), $request->payment($this->payments), $request->expectedTotal());
        $this->cart->clear();
        $paymentUrl = $this->onlinePayment->urlAfterCheckout($order);

        return $paymentUrl === null
            ? redirect()->route('headless.shop.public.orders.show', $order->reference)->with(Flash::SUCCESS, __('headless::shop.public.ordered'))
            : Inertia::location($paymentUrl);
    }

    public function order(Request $request, string $reference): Response
    {
        $order = $this->orders->findByReferenceOrFail($reference);

        return HeadlessPage::render('Shop/Public/Order', [
            'order' => CustomerOrderResource::make($order)->resolve($request),
            'indexUrl' => route('headless.shop.public.index'),
            'payUrl' => $this->onlinePayment->isPossible($order) ? route('headless.shop.public.orders.pay', $reference) : null,
        ]);
    }

    public function pay(string $reference): SymfonyResponse
    {
        $url = $this->onlinePayment->urlFor($this->orders->findByReferenceOrFail($reference));

        return $url === null ? redirect()->route('headless.shop.public.orders.show', $reference) : Inertia::location($url);
    }
}
