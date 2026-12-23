<?php

namespace Ssdev\Headless\Features\Crm\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Crm\DealBoard;
use Ssdev\Headless\Features\Crm\DealRepository;
use Ssdev\Headless\Features\Crm\DealService;
use Ssdev\Headless\Features\Crm\Http\RecordPageProps;
use Ssdev\Headless\Features\Crm\Http\RecordPresets;
use Ssdev\Headless\Features\Crm\Http\Requests\ListDealsRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\MoveDealRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SaveDealRequest;
use Ssdev\Headless\Features\Crm\Http\Resources\DealResource;
use Ssdev\Headless\Features\Crm\Http\Resources\StageResource;
use Ssdev\Headless\Features\Crm\StageRepository;
use Ssdev\Headless\Features\Crm\StageType;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class DealController
{
    public function __construct(
        private DealRepository $deals,
        private DealService $service,
        private RecordPageProps $props,
        private StageRepository $stages,
        private DealBoard $board,
        private RecordPresets $presets,
    ) {}

    public function index(ListDealsRequest $request): Response
    {
        $deals = $this->deals->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Crm/Deals/Index', [
            'deals' => DealResource::collection($deals)->response()->getData(true),
            'filters' => $request->filters(),
            'stages' => StageResource::collection($this->stages->all())->resolve($request),
            'statuses' => array_column(StageType::cases(), 'value'),
            'boardUrl' => route('headless.crm.deals.board'),
            'can' => $this->props->can($request->user()),
            'members' => $this->props->form($request->user())['members'],
            'indexUrl' => route('headless.crm.deals.index'),
            'createUrl' => route('headless.crm.deals.create'),
        ]);
    }

    public function create(Request $request): Response
    {
        return HeadlessPage::render('Crm/Deals/Create', [
            ...$this->props->form($request->user()),
            'preset' => $this->presets->fromQuery($request),
            'stages' => StageResource::collection($this->stages->all())->resolve($request),
            'currency' => config('headless.crm.currency'),
            'indexUrl' => route('headless.crm.deals.index'),
            'storeUrl' => route('headless.crm.deals.store'),
        ]);
    }

    public function store(SaveDealRequest $request): RedirectResponse
    {
        $deal = $this->service->create($request->fields(), $request->stageId());

        return redirect()->route('headless.crm.deals.show', $deal->id)->with(Flash::SUCCESS, __('headless::crm.deals.created'));
    }

    public function show(Request $request, string $deal): Response
    {
        $found = $this->deals->findOrFail($deal);

        return HeadlessPage::render('Crm/Deals/Show', [
            'deal' => DealResource::make($found)->resolve($request),
            ...$this->props->form($request->user()),
            ...$this->props->activities($request, $found),
            'stages' => StageResource::collection($this->stages->all())->resolve($request),
            'stageUrl' => route('headless.crm.deals.stage.update', $found->id),
            'contactBaseUrl' => route('headless.crm.contacts.index'),
            'companyBaseUrl' => route('headless.crm.companies.index'),
            'can' => $this->props->can($request->user()),
            'indexUrl' => route('headless.crm.deals.index'),
            'updateUrl' => route('headless.crm.deals.update', $found->id),
            'deleteUrl' => route('headless.crm.deals.destroy', $found->id),
        ]);
    }

    public function update(SaveDealRequest $request, string $deal): RedirectResponse
    {
        $this->service->update($this->deals->findOrFail($deal), $request->fields());

        return back()->with(Flash::SUCCESS, __('headless::crm.deals.updated'));
    }

    public function board(ListDealsRequest $request): Response
    {
        return HeadlessPage::render('Crm/Deals/Board', [
            'columns' => $this->board->columns($request, $request->criteria()),
            'filters' => $request->filters(),
            'currency' => config('headless.crm.currency'),
            'can' => $this->props->can($request->user()),
            'members' => $this->props->form($request->user())['members'],
            'boardUrl' => route('headless.crm.deals.board'),
            'indexUrl' => route('headless.crm.deals.index'),
            'createUrl' => route('headless.crm.deals.create'),
        ]);
    }

    public function move(MoveDealRequest $request, string $deal): RedirectResponse
    {
        $moved = $this->service->move($request->user(), $this->deals->findOrFail($deal), $request->stageId());

        return back()->with(Flash::SUCCESS, __('headless::crm.deals.moved', ['stage' => $moved->stage->name]));
    }

    public function destroy(string $deal): RedirectResponse
    {
        $this->service->delete($this->deals->findOrFail($deal));

        return redirect()->route('headless.crm.deals.index')->with(Flash::SUCCESS, __('headless::crm.deals.deleted'));
    }
}
