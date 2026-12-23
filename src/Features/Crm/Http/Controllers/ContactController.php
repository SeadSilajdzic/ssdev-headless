<?php

namespace Ssdev\Headless\Features\Crm\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Inertia\Response;
use Ssdev\Headless\Features\Crm\ContactRepository;
use Ssdev\Headless\Features\Crm\ContactService;
use Ssdev\Headless\Features\Crm\Criteria\FilterByColumn;
use Ssdev\Headless\Features\Crm\Criteria\SortRecords;
use Ssdev\Headless\Features\Crm\DealRepository;
use Ssdev\Headless\Features\Crm\Http\RecordPageProps;
use Ssdev\Headless\Features\Crm\Http\RecordPresets;
use Ssdev\Headless\Features\Crm\Http\Requests\ListContactsRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SaveContactRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SuggestRequest;
use Ssdev\Headless\Features\Crm\Http\Resources\ContactResource;
use Ssdev\Headless\Features\Crm\Http\Resources\DealResource;
use Ssdev\Headless\Features\Crm\Http\Resources\ReferenceResource;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class ContactController
{
    private const RELATED = 10;

    public function __construct(
        private ContactRepository $contacts,
        private ContactService $service,
        private RecordPageProps $props,
        private DealRepository $deals,
        private RecordPresets $presets,
    ) {}

    public function index(ListContactsRequest $request): Response
    {
        $contacts = $this->contacts->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Crm/Contacts/Index', [
            'contacts' => ContactResource::collection($contacts)->response()->getData(true),
            'filters' => $request->filters(),
            'can' => $this->props->can($request->user()),
            'members' => $this->props->form($request->user())['members'],
            'indexUrl' => route('headless.crm.contacts.index'),
            'createUrl' => route('headless.crm.contacts.create'),
        ]);
    }

    public function create(Request $request): Response
    {
        return HeadlessPage::render('Crm/Contacts/Create', [
            ...$this->props->form($request->user()),
            'preset' => $this->presets->fromQuery($request),
            'indexUrl' => route('headless.crm.contacts.index'),
            'storeUrl' => route('headless.crm.contacts.store'),
        ]);
    }

    public function store(SaveContactRequest $request): RedirectResponse
    {
        $contact = $this->service->create($request->fields());

        return redirect()->route('headless.crm.contacts.show', $contact->id)->with(Flash::SUCCESS, __('headless::crm.contacts.created'));
    }

    public function show(Request $request, string $contact): Response
    {
        $found = $this->contacts->findOrFail($contact);

        return HeadlessPage::render('Crm/Contacts/Show', [
            'contact' => ContactResource::make($found)->resolve($request),
            ...$this->props->form($request->user()),
            ...$this->props->activities($request, $found),
            'deals' => DealResource::collection($this->deals->first([new FilterByColumn('contact_id', $found->id), new SortRecords('created_at', SortRecords::DESCENDING)], self::RELATED))->resolve($request),
            'dealsUrl' => route('headless.crm.deals.index', ['contact' => $found->id]),
            'newDealUrl' => route('headless.crm.deals.create', ['contact' => $found->id]),
            'dealBaseUrl' => route('headless.crm.deals.index'),
            'companyBaseUrl' => route('headless.crm.companies.index'),
            'can' => $this->props->can($request->user()),
            'indexUrl' => route('headless.crm.contacts.index'),
            'updateUrl' => route('headless.crm.contacts.update', $found->id),
            'deleteUrl' => route('headless.crm.contacts.destroy', $found->id),
        ]);
    }

    public function update(SaveContactRequest $request, string $contact): RedirectResponse
    {
        $this->service->update($this->contacts->findOrFail($contact), $request->fields());

        return back()->with(Flash::SUCCESS, __('headless::crm.contacts.updated'));
    }

    public function suggest(SuggestRequest $request): AnonymousResourceCollection
    {
        return ReferenceResource::collection($this->contacts->suggest($request->search()));
    }

    public function destroy(string $contact): RedirectResponse
    {
        $this->service->delete($this->contacts->findOrFail($contact));

        return redirect()->route('headless.crm.contacts.index')->with(Flash::SUCCESS, __('headless::crm.contacts.deleted'));
    }
}
