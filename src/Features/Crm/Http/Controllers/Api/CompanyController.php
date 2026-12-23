<?php

namespace Ssdev\Headless\Features\Crm\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Crm\CompanyRepository;
use Ssdev\Headless\Features\Crm\CompanyService;
use Ssdev\Headless\Features\Crm\Http\Requests\ListCompaniesRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SaveCompanyRequest;
use Ssdev\Headless\Features\Crm\Http\Resources\CompanyResource;

final class CompanyController
{
    public function __construct(
        private CompanyRepository $companies,
        private CompanyService $service,
    ) {}

    public function index(ListCompaniesRequest $request): AnonymousResourceCollection
    {
        return CompanyResource::collection($this->companies->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString());
    }

    public function store(SaveCompanyRequest $request): JsonResponse
    {
        return CompanyResource::make($this->service->create($request->fields()))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(string $company): CompanyResource
    {
        return CompanyResource::make($this->companies->findOrFail($company));
    }

    public function update(SaveCompanyRequest $request, string $company): CompanyResource
    {
        $this->service->update($this->companies->findOrFail($company), $request->fields());

        return CompanyResource::make($this->companies->findOrFail($company));
    }

    public function destroy(string $company): Response
    {
        $this->service->delete($this->companies->findOrFail($company));

        return response()->noContent();
    }
}
