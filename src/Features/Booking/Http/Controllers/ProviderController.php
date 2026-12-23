<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\BookingPermission;
use Ssdev\Headless\Features\Booking\Http\Requests\ListByNameRequest;
use Ssdev\Headless\Features\Booking\Http\Requests\SaveProviderRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\ProviderResource;
use Ssdev\Headless\Features\Booking\Provider;
use Ssdev\Headless\Features\Booking\ProviderRepository;
use Ssdev\Headless\Features\Booking\ProviderService;
use Ssdev\Headless\Features\Booking\ServiceRepository;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Permissions\ActiveMembers;
use Ssdev\Headless\Support\Flash;
use Ssdev\Headless\Support\Records\ReferenceResource;

final class ProviderController
{
    public function __construct(
        private ProviderRepository $providers,
        private ProviderService $service,
        private ServiceRepository $services,
        private ActiveMembers $members,
        private BookingClock $clock,
    ) {}

    public function index(ListByNameRequest $request): Response
    {
        $providers = $this->providers->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Booking/Providers/Index', [
            'providers' => ProviderResource::collection($providers)->response()->getData(true),
            'filters' => $request->filters(),
            'indexUrl' => route('headless.booking.providers.index'),
            'createUrl' => route('headless.booking.providers.create'),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form($request, null);
    }

    public function store(SaveProviderRequest $request): RedirectResponse
    {
        $this->service->save(new Provider, $request->fields(), $request->serviceIds(), $request->hours());

        return redirect()->route('headless.booking.providers.index')->with(Flash::SUCCESS, __('headless::booking.providers.created'));
    }

    public function edit(Request $request, string $provider): Response
    {
        return $this->form($request, $this->providers->findOrFail($provider));
    }

    public function update(SaveProviderRequest $request, string $provider): RedirectResponse
    {
        $this->service->save($this->providers->findOrFail($provider), $request->fields(), $request->serviceIds(), $request->hours());

        return back()->with(Flash::SUCCESS, __('headless::booking.providers.updated'));
    }

    public function destroy(string $provider): RedirectResponse
    {
        $this->service->delete($this->providers->findOrFail($provider));

        return redirect()->route('headless.booking.providers.index')->with(Flash::SUCCESS, __('headless::booking.providers.deleted'));
    }

    private function form(Request $request, ?Provider $provider): Response
    {
        return HeadlessPage::render('Booking/Providers/Edit', [
            'provider' => $provider === null ? null : ProviderResource::make($provider)->resolve($request),
            'services' => ReferenceResource::collection($this->services->all())->resolve($request),
            'members' => $this->members->options(BookingPermission::View, $request->user()),
            'timezone' => $this->clock->timezone(),
            'indexUrl' => route('headless.booking.providers.index'),
            'submitUrl' => $provider === null ? route('headless.booking.providers.store') : route('headless.booking.providers.update', $provider->id),
        ]);
    }
}
