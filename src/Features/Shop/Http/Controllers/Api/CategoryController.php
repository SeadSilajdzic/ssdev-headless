<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Shop\Category;
use Ssdev\Headless\Features\Shop\CategoryRepository;
use Ssdev\Headless\Features\Shop\CategoryService;
use Ssdev\Headless\Features\Shop\Http\Requests\SaveCategoryRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\CategoryResource;

final class CategoryController
{
    public function __construct(
        private CategoryRepository $categories,
        private CategoryService $service,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection($this->categories->all());
    }

    public function store(SaveCategoryRequest $request): JsonResponse
    {
        return CategoryResource::make($this->service->save(new Category, $request->name()))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(SaveCategoryRequest $request, string $category): CategoryResource
    {
        return CategoryResource::make($this->service->save($this->categories->findOrFail($category), $request->name()));
    }

    public function destroy(string $category): Response
    {
        $this->service->delete($this->categories->findOrFail($category));

        return response()->noContent();
    }
}
