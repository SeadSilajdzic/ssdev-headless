<?php

namespace Ssdev\Headless\Features\Crm\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Crm\ActivityRepository;
use Ssdev\Headless\Features\Crm\ActivityService;
use Ssdev\Headless\Features\Crm\ActivitySubject;
use Ssdev\Headless\Features\Crm\Http\RecordPageProps;
use Ssdev\Headless\Features\Crm\Http\Requests\ListTasksRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SaveActivityRequest;
use Ssdev\Headless\Features\Crm\Http\Resources\ActivityResource;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class ActivityController
{
    public function __construct(
        private ActivityRepository $activities,
        private ActivityService $service,
        private RecordPageProps $props,
    ) {}

    public function tasks(ListTasksRequest $request): Response
    {
        $tasks = $this->activities->tasks($request->criteria(), $request->perPage())->withQueryString();

        return HeadlessPage::render('Crm/Tasks/Index', [
            'tasks' => ActivityResource::collection($tasks)->response()->getData(true),
            'filters' => $request->filters(),
            'members' => $this->props->form($request->user())['members'],
            'can' => $this->props->can($request->user()),
            'indexUrl' => route('headless.crm.tasks.index'),
            'activitiesUrl' => route('headless.crm.activities.store'),
            'subjectUrls' => [
                ActivitySubject::Company->value => route('headless.crm.companies.index'),
                ActivitySubject::Contact->value => route('headless.crm.contacts.index'),
                ActivitySubject::Deal->value => route('headless.crm.deals.index'),
            ],
        ]);
    }

    public function store(SaveActivityRequest $request): RedirectResponse
    {
        $this->service->add($request->user(), $this->activities->subject($request->subjectType(), $request->subjectId()), $request->fields());

        return back()->with(Flash::SUCCESS, __('headless::crm.activities.created'));
    }

    public function complete(string $activity): RedirectResponse
    {
        $this->service->complete($this->activities->findOrFail($activity));

        return back()->with(Flash::SUCCESS, __('headless::crm.activities.completed'));
    }

    public function reopen(string $activity): RedirectResponse
    {
        $this->service->reopen($this->activities->findOrFail($activity));

        return back()->with(Flash::SUCCESS, __('headless::crm.activities.reopened'));
    }

    public function destroy(Request $request, string $activity): RedirectResponse
    {
        $this->service->delete($request->user(), $this->activities->findOrFail($activity));

        return back()->with(Flash::SUCCESS, __('headless::crm.activities.deleted'));
    }
}
