<?php

namespace Ssdev\Headless\Features\Shop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Ssdev\Headless\Features\Shop\Category;
use Ssdev\Headless\Features\Shop\CategoryRepository;
use Ssdev\Headless\Features\Shop\CategoryService;
use Ssdev\Headless\Features\Shop\Http\Requests\SaveCategoryRequest;
use Ssdev\Headless\Features\Shop\Http\Resources\CategoryResource;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class CategoryController
{
    public function __construct(
        private CategoryRepository $categories,
        private CategoryService $service,
    ) {}

    public function index(): Response
    {
        return HeadlessPage::render('Shop/Categories/Index', [
            'categories' => CategoryResource::collection($this->categories->all())->resolve(),
            'indexUrl' => route('headless.shop.categories.index'),
        ]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $this->service->save(new Category, $request->name());

        return back()->with(Flash::SUCCESS, __('headless::shop.categories.created'));
    }

    public function update(SaveCategoryRequest $request, string $category): RedirectResponse
    {
        $this->service->save($this->categories->findOrFail($category), $request->name());

        return back()->with(Flash::SUCCESS, __('headless::shop.categories.updated'));
    }

    public function destroy(string $category): RedirectResponse
    {
        $this->service->delete($this->categories->findOrFail($category));

        return back()->with(Flash::SUCCESS, __('headless::shop.categories.deleted'));
    }
}
