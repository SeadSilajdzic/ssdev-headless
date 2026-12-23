<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Shop\CategoryRepository;
use Ssdev\Headless\Features\Shop\Http\Requests\ListProductsRequest;
use Ssdev\Headless\Features\Shop\Http\Requests\SaveProductRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\ProductResource;
use Ssdev\Headless\Features\Shop\Http\ShopAbilities;
use Ssdev\Headless\Features\Shop\Product;
use Ssdev\Headless\Features\Shop\ProductImages;
use Ssdev\Headless\Features\Shop\ProductRepository;
use Ssdev\Headless\Features\Shop\ProductService;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;
use Ssdev\Headless\Support\Records\ReferenceResource;

final class ProductController
{
    public function __construct(
        private ProductRepository $products,
        private ProductService $service,
        private CategoryRepository $categories,
        private ProductImages $images,
    ) {}

    public function index(ListProductsRequest $request): Response
    {
        $products = $this->products->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Shop/Products/Index', [
            'products' => ProductResource::collection($products)->response()->getData(true),
            'filters' => $request->filters(),
            'categories' => ReferenceResource::collection($this->categories->all())->resolve($request),
            'can' => ShopAbilities::of($request),
            'indexUrl' => route('headless.shop.products.index'),
            'createUrl' => route('headless.shop.products.create'),
            'publicUrl' => config('headless.shop.public') ? route('headless.shop.public.index') : null,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form($request, null);
    }

    public function store(SaveProductRequest $request): RedirectResponse
    {
        $product = $this->service->save(new Product, $request->fields(), $request->variants());

        return redirect()->route('headless.shop.products.edit', $product->id)->with(Flash::SUCCESS, __('headless::shop.products.created'));
    }

    public function edit(Request $request, string $product): Response
    {
        return $this->form($request, $this->products->findOrFail($product));
    }

    public function update(SaveProductRequest $request, string $product): RedirectResponse
    {
        $this->service->save($this->products->findOrFail($product), $request->fields(), $request->variants());

        return back()->with(Flash::SUCCESS, __('headless::shop.products.updated'));
    }

    public function destroy(string $product): RedirectResponse
    {
        $this->service->delete($this->products->findOrFail($product));

        return redirect()->route('headless.shop.products.index')->with(Flash::SUCCESS, __('headless::shop.products.deleted'));
    }

    private function form(Request $request, ?Product $product): Response
    {
        return HeadlessPage::render('Shop/Products/Edit', [
            'product' => $product === null ? null : ProductResource::make($product)->resolve($request),
            'categories' => ReferenceResource::collection($this->categories->all())->resolve($request),
            'currency' => config('headless.shop.currency'),
            'images' => $this->images->constraints(),
            'can' => ShopAbilities::of($request),
            'indexUrl' => route('headless.shop.products.index'),
            'submitUrl' => $product === null ? route('headless.shop.products.store') : route('headless.shop.products.update', $product->id),
            'imagesUrl' => $product === null ? null : route('headless.shop.products.images.store', $product->id),
            'publicUrl' => $product?->is_active && config('headless.shop.public') ? route('headless.shop.public.products.show', $product->slug) : null,
        ]);
    }
}
