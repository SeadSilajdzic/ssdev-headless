<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Shop\Http\Requests\CartLineRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\CartResource;
use Ssdev\Headless\Features\Shop\ProductRepository;
use Ssdev\Headless\Features\Shop\SessionCart;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class CartController
{
    public function __construct(
        private SessionCart $cart,
        private ProductRepository $products,
    ) {}

    public function show(Request $request): Response
    {
        $cart = $this->cart->cart();

        // The page says what changed once; after that the cart is what it shows.
        if ($cart->isAdjusted) {
            $this->cart->keepOnly($cart);
        }

        return HeadlessPage::render('Shop/Public/Cart', [
            'cart' => CartResource::make($cart)->resolve($request),
            'maxQuantity' => SessionCart::MAX_QUANTITY,
            'indexUrl' => route('headless.shop.public.index'),
            'cartUrl' => route('headless.shop.public.cart.show'),
            'checkoutUrl' => route('headless.shop.public.checkout.show'),
        ]);
    }

    public function store(CartLineRequest $request): RedirectResponse
    {
        abort_unless($this->products->buyableVariants([$request->variantId()])->isNotEmpty(), 404);
        $this->cart->add($request->variantId(), $request->quantity());

        return back()->with(Flash::SUCCESS, __('headless::shop.public.added'));
    }

    public function update(CartLineRequest $request): RedirectResponse
    {
        $this->cart->set($request->variantId(), $request->quantity());

        return back();
    }
}
