<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Shop\CartBuilder;
use Ssdev\Headless\Features\Shop\CategoryRepository;
use Ssdev\Headless\Features\Shop\CheckoutService;
use Ssdev\Headless\Features\Shop\Http\Requests\BrowseProductsRequest;
use Ssdev\Headless\Features\Shop\Http\Requests\PlaceOrderRequest;
use Ssdev\Headless\Features\Shop\Http\Requests\PriceCartRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\CartResource;
use Ssdev\Headless\Features\Shop\Http\Resources\CustomerOrderResource;
use Ssdev\Headless\Features\Shop\Http\Resources\PublicCategoryResource;
use Ssdev\Headless\Features\Shop\Http\Resources\PublicProductResource;
use Ssdev\Headless\Features\Shop\Http\Resources\PublicShippingMethodResource;
use Ssdev\Headless\Features\Shop\OnlinePayment;
use Ssdev\Headless\Features\Shop\OrderRepository;
use Ssdev\Headless\Features\Shop\Payments\PaymentMethod;
use Ssdev\Headless\Features\Shop\Payments\PaymentMethods;
use Ssdev\Headless\Features\Shop\ProductRepository;
use Ssdev\Headless\Features\Shop\ShippingMethodRepository;

final class PublicShopController
{
    public function __construct(
        private ProductRepository $products,
        private CategoryRepository $categories,
        private ShippingMethodRepository $shipping,
        private PaymentMethods $payments,
        private OrderRepository $orders,
        private CartBuilder $carts,
        private CheckoutService $checkout,
        private OnlinePayment $onlinePayment,
    ) {}

    public function products(BrowseProductsRequest $request): AnonymousResourceCollection
    {
        return PublicProductResource::collection($this->products->paginatePublic([...$request->criteria(), $request->ordering()], $request->perPage())->withQueryString());
    }

    public function product(string $slug): PublicProductResource
    {
        return PublicProductResource::make($this->products->findPublicOrFail($slug));
    }

    public function categories(): AnonymousResourceCollection
    {
        return PublicCategoryResource::collection($this->categories->public());
    }

    public function checkoutOptions(Request $request): JsonResponse
    {
        return response()->json(['data' => [
            'currency' => config('headless.shop.currency'),
            'shipping_methods' => PublicShippingMethodResource::collection($this->shipping->active())->resolve($request),
            'payment_methods' => array_map(fn (PaymentMethod $method) => ['key' => $method->key(), 'label' => $method->label()], $this->payments->available()),
        ]]);
    }

    public function priceCart(PriceCartRequest $request): CartResource
    {
        return CartResource::make($this->carts->build($request->quantities()));
    }

    public function placeOrder(PlaceOrderRequest $request): JsonResponse
    {
        $order = $this->checkout->place($this->carts->build($request->quantities()), $request->address(), $request->shipping($this->shipping), $request->payment($this->payments), $request->expectedTotal());

        return CustomerOrderResource::make($order)
            ->additional(['payment_url' => $this->onlinePayment->urlAfterCheckout($order)])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function order(string $reference): CustomerOrderResource
    {
        return CustomerOrderResource::make($this->orders->findByReferenceOrFail($reference));
    }

    public function pay(string $reference): JsonResponse
    {
        return response()->json(['payment_url' => $this->onlinePayment->urlFor($this->orders->findByReferenceOrFail($reference))]);
    }
}
