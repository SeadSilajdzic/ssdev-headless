<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Booking\Http\Requests\ListByNameRequest;
use Ssdev\Headless\Features\Booking\Http\Requests\SaveServiceRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\ServiceResource;
use Ssdev\Headless\Features\Booking\ServiceCatalogService;
use Ssdev\Headless\Features\Booking\ServiceRepository;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

final class ServiceController
{
    public function __construct(
        private ServiceRepository $services,
        private ServiceCatalogService $service,
    ) {}

    public function index(ListByNameRequest $request): Response
    {
        $services = $this->services->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Booking/Services/Index', [
            'services' => ServiceResource::collection($services)->response()->getData(true),
            'filters' => $request->filters(),
            'indexUrl' => route('headless.booking.services.index'),
            'createUrl' => route('headless.booking.services.create'),
        ]);
    }

    public function create(): Response
    {
        return HeadlessPage::render('Booking/Services/Edit', [
            'service' => null,
            'currency' => config('headless.booking.currency'),
            'indexUrl' => route('headless.booking.services.index'),
            'submitUrl' => route('headless.booking.services.store'),
        ]);
    }

    public function store(SaveServiceRequest $request): RedirectResponse
    {
        $this->service->create($request->fields());

        return redirect()->route('headless.booking.services.index')->with(Flash::SUCCESS, __('headless::booking.services.created'));
    }

    public function edit(Request $request, string $service): Response
    {
        $found = $this->services->findOrFail($service);

        return HeadlessPage::render('Booking/Services/Edit', [
            'service' => ServiceResource::make($found)->resolve($request),
            'currency' => config('headless.booking.currency'),
            'indexUrl' => route('headless.booking.services.index'),
            'submitUrl' => route('headless.booking.services.update', $found->id),
        ]);
    }

    public function update(SaveServiceRequest $request, string $service): RedirectResponse
    {
        $this->service->update($this->services->findOrFail($service), $request->fields());

        return back()->with(Flash::SUCCESS, __('headless::booking.services.updated'));
    }

    public function destroy(string $service): RedirectResponse
    {
        $this->service->delete($this->services->findOrFail($service));

        return redirect()->route('headless.booking.services.index')->with(Flash::SUCCESS, __('headless::booking.services.deleted'));
    }
}
