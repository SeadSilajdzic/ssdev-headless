<?php

namespace Ssdev\Headless\Features\Crm\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Inertia\Response;
use Ssdev\Headless\Features\Crm\CompanyRepository;
use Ssdev\Headless\Features\Crm\CompanyService;
use Ssdev\Headless\Features\Crm\ContactRepository;
use Ssdev\Headless\Features\Crm\Criteria\FilterByColumn;
use Ssdev\Headless\Features\Crm\Criteria\SortRecords;
use Ssdev\Headless\Features\Crm\DealRepository;
use Ssdev\Headless\Features\Crm\Http\RecordPageProps;
use Ssdev\Headless\Features\Crm\Http\Requests\ListCompaniesRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SaveCompanyRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SuggestRequest;
use Ssdev\Headless\Features\Crm\Http\Resources\CompanyResource;
use Ssdev\Headless\Features\Crm\Http\Resources\ContactResource;
use Ssdev\Headless\Features\Crm\Http\Resources\DealResource;
use Ssdev\Headless\Features\Crm\Http\Resources\ReferenceResource;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class CompanyController
{
    private const RELATED = 10;

    public function __construct(
        private CompanyRepository $companies,
        private CompanyService $service,
        private RecordPageProps $props,
        private DealRepository $deals,
        private ContactRepository $contacts,
    ) {}

    public function index(ListCompaniesRequest $request): Response
    {
        $companies = $this->companies->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Crm/Companies/Index', [
            'companies' => CompanyResource::collection($companies)->response()->getData(true),
            'filters' => $request->filters(),
            'can' => $this->props->can($request->user()),
            'members' => $this->props->form($request->user())['members'],
            'indexUrl' => route('headless.crm.companies.index'),
            'createUrl' => route('headless.crm.companies.create'),
        ]);
    }

    public function create(Request $request): Response
    {
        return HeadlessPage::render('Crm/Companies/Create', [
            ...$this->props->form($request->user()),
            'indexUrl' => route('headless.crm.companies.index'),
            'storeUrl' => route('headless.crm.companies.store'),
        ]);
    }

    public function store(SaveCompanyRequest $request): RedirectResponse
    {
        $company = $this->service->create($request->fields());

        return redirect()->route('headless.crm.companies.show', $company->id)->with(Flash::SUCCESS, __('headless::crm.companies.created'));
    }

    public function show(Request $request, string $company): Response
    {
        $found = $this->companies->findOrFail($company);

        return HeadlessPage::render('Crm/Companies/Show', [
            'company' => CompanyResource::make($found)->resolve($request),
            ...$this->props->form($request->user()),
            ...$this->props->activities($request, $found),
            'deals' => DealResource::collection($this->deals->first([new FilterByColumn('company_id', $found->id), new SortRecords('created_at', SortRecords::DESCENDING)], self::RELATED))->resolve($request),
            'dealsUrl' => route('headless.crm.deals.index', ['company' => $found->id]),
            'newDealUrl' => route('headless.crm.deals.create', ['company' => $found->id]),
            'dealBaseUrl' => route('headless.crm.deals.index'),
            'contacts' => ContactResource::collection($this->contacts->paginate([new FilterByColumn('company_id', $found->id), new SortRecords('name')], self::RELATED))->resolve($request),
            'contactsUrl' => route('headless.crm.contacts.index', ['company' => $found->id]),
            'newContactUrl' => route('headless.crm.contacts.create', ['company' => $found->id]),
            'contactBaseUrl' => route('headless.crm.contacts.index'),
            'can' => $this->props->can($request->user()),
            'indexUrl' => route('headless.crm.companies.index'),
            'updateUrl' => route('headless.crm.companies.update', $found->id),
            'deleteUrl' => route('headless.crm.companies.destroy', $found->id),
        ]);
    }

    public function update(SaveCompanyRequest $request, string $company): RedirectResponse
    {
        $this->service->update($this->companies->findOrFail($company), $request->fields());

        return back()->with(Flash::SUCCESS, __('headless::crm.companies.updated'));
    }

    public function suggest(SuggestRequest $request): AnonymousResourceCollection
    {
        return ReferenceResource::collection($this->companies->suggest($request->search()));
    }

    public function destroy(string $company): RedirectResponse
    {
        $this->service->delete($this->companies->findOrFail($company));

        return redirect()->route('headless.crm.companies.index')->with(Flash::SUCCESS, __('headless::crm.companies.deleted'));
    }
}
