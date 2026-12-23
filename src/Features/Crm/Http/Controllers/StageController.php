<?php

namespace Ssdev\Headless\Features\Crm\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Crm\Http\Requests\OrderStagesRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SaveStageRequest;
use Ssdev\Headless\Features\Crm\Http\Resources\StageResource;
use Ssdev\Headless\Features\Crm\StageRepository;
use Ssdev\Headless\Features\Crm\StageService;
use Ssdev\Headless\Features\Crm\StageType;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class StageController
{
    public function __construct(
        private StageRepository $stages,
        private StageService $service,
    ) {}

    public function index(Request $request): Response
    {
        return HeadlessPage::render('Crm/Stages/Index', [
            'stages' => StageResource::collection($this->stages->all())->resolve($request),
            'types' => array_column(StageType::cases(), 'value'),
            'indexUrl' => route('headless.crm.stages.index'),
            'orderUrl' => route('headless.crm.stages.order'),
        ]);
    }

    public function store(SaveStageRequest $request): RedirectResponse
    {
        $this->service->create($request->name(), $request->type());

        return back()->with(Flash::SUCCESS, __('headless::crm.stages.created'));
    }

    public function update(SaveStageRequest $request, string $stage): RedirectResponse
    {
        $this->service->rename($this->stages->findOrFail($stage), $request->name());

        return back()->with(Flash::SUCCESS, __('headless::crm.stages.updated'));
    }

    public function reorder(OrderStagesRequest $request): RedirectResponse
    {
        $this->service->reorder($request->stageIds());

        return back()->with(Flash::SUCCESS, __('headless::crm.stages.reordered'));
    }

    public function destroy(string $stage): RedirectResponse
    {
        $this->service->delete($this->stages->findOrFail($stage));

        return back()->with(Flash::SUCCESS, __('headless::crm.stages.deleted'));
    }
}
