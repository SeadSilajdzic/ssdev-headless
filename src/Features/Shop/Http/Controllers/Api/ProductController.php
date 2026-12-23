<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Shop\Http\Requests\ListProductsRequest;
use Ssdev\Headless\Features\Shop\Http\Requests\SaveProductRequest;
use Ssdev\Headless\Features\Shop\Http\Requests\UploadImageRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\ProductResource;
use Ssdev\Headless\Features\Shop\Product;
use Ssdev\Headless\Features\Shop\ProductImages;
use Ssdev\Headless\Features\Shop\ProductRepository;
use Ssdev\Headless\Features\Shop\ProductService;

final class ProductController
{
    public function __construct(
        private ProductRepository $products,
        private ProductService $service,
        private ProductImages $images,
    ) {}

    public function index(ListProductsRequest $request): AnonymousResourceCollection
    {
        return ProductResource::collection($this->products->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString());
    }

    public function store(SaveProductRequest $request): JsonResponse
    {
        $product = $this->service->save(new Product, $request->fields(), $request->variants());

        return $this->show((string) $product->id)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(string $product): ProductResource
    {
        return ProductResource::make($this->products->findOrFail($product));
    }

    public function update(SaveProductRequest $request, string $product): ProductResource
    {
        $this->service->save($this->products->findOrFail($product), $request->fields(), $request->variants());

        return $this->show($product);
    }

    public function destroy(string $product): Response
    {
        $this->service->delete($this->products->findOrFail($product));

        return response()->noContent();
    }

    public function addImage(UploadImageRequest $request, string $product): JsonResponse
    {
        $this->images->add($this->products->findOrFail($product), $request->file('image'));

        return $this->show($product)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function makeImageFirst(string $product, string $image): ProductResource
    {
        $found = $this->products->findOrFail($product);
        $this->images->makeFirst($found, $found->images()->findOrFail($image));

        return $this->show($product);
    }

    public function removeImage(string $product, string $image): Response
    {
        $this->images->remove($this->products->findOrFail($product)->images()->findOrFail($image));

        return response()->noContent();
    }
}
