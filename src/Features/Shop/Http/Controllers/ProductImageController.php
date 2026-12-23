<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Ssdev\Headless\Features\Shop\Http\Requests\UploadImageRequest;
use Ssdev\Headless\Features\Shop\ProductImages;
use Ssdev\Headless\Features\Shop\ProductRepository;
use Ssdev\Headless\Support\Flash;

final class ProductImageController
{
    public function __construct(
        private ProductRepository $products,
        private ProductImages $images,
    ) {}

    public function store(UploadImageRequest $request, string $product): RedirectResponse
    {
        $this->images->add($this->products->findOrFail($product), $request->file('image'));

        return back()->with(Flash::SUCCESS, __('headless::shop.products.image_added'));
    }

    public function makeFirst(string $product, string $image): RedirectResponse
    {
        $found = $this->products->findOrFail($product);
        $this->images->makeFirst($found, $found->images()->findOrFail($image));

        return back()->with(Flash::SUCCESS, __('headless::shop.products.image_moved'));
    }

    public function destroy(string $product, string $image): RedirectResponse
    {
        $this->images->remove($this->products->findOrFail($product)->images()->findOrFail($image));

        return back()->with(Flash::SUCCESS, __('headless::shop.products.image_removed'));
    }
}
