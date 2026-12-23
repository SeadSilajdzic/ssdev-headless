<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Shop\CategoryRepository;
use Ssdev\Headless\Features\Shop\Http\Requests\BrowseProductsRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\PublicCategoryResource;
use Ssdev\Headless\Features\Shop\Http\Resources\PublicProductResource;
use Ssdev\Headless\Features\Shop\ProductRepository;
use Ssdev\Headless\Features\Shop\SessionCart;
use Ssdev\Headless\Http\Inertia\HeadlessPage;

/**
 * The shop as visitors see it, who need no account.
 */
final class CatalogController
{
    public function __construct(
        private ProductRepository $products,
        private CategoryRepository $categories,
        private SessionCart $cart,
    ) {}

    public function index(BrowseProductsRequest $request): Response
    {
        $products = $this->products->paginatePublic([...$request->criteria(), $request->ordering()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Shop/Public/Index', [
            'products' => PublicProductResource::collection($products)->response()->getData(true),
            'filters' => $request->filters(),
            'categories' => PublicCategoryResource::collection($this->categories->public())->resolve($request),
            'cartCount' => $this->cart->count(),
            'indexUrl' => route('headless.shop.public.index'),
            'cartUrl' => route('headless.shop.public.cart.show'),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        return HeadlessPage::render('Shop/Public/Product', [
            'product' => PublicProductResource::make($this->products->findPublicOrFail($slug))->resolve($request),
            'maxQuantity' => SessionCart::MAX_QUANTITY,
            'cartCount' => $this->cart->count(),
            'indexUrl' => route('headless.shop.public.index'),
            'cartUrl' => route('headless.shop.public.cart.show'),
        ]);
    }
}
