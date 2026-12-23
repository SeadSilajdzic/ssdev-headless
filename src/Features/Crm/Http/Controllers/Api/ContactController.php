<?php

namespace Ssdev\Headless\Features\Crm\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Crm\ContactRepository;
use Ssdev\Headless\Features\Crm\ContactService;
use Ssdev\Headless\Features\Crm\Http\Requests\ListContactsRequest;
use Ssdev\Headless\Features\Crm\Http\Requests\SaveContactRequest;
use Ssdev\Headless\Features\Crm\Http\Resources\ContactResource;

final class ContactController
{
    public function __construct(
        private ContactRepository $contacts,
        private ContactService $service,
    ) {}

    public function index(ListContactsRequest $request): AnonymousResourceCollection
    {
        return ContactResource::collection($this->contacts->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString());
    }

    public function store(SaveContactRequest $request): JsonResponse
    {
        return ContactResource::make($this->service->create($request->fields()))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(string $contact): ContactResource
    {
        return ContactResource::make($this->contacts->findOrFail($contact));
    }

    public function update(SaveContactRequest $request, string $contact): ContactResource
    {
        $this->service->update($this->contacts->findOrFail($contact), $request->fields());

        return ContactResource::make($this->contacts->findOrFail($contact));
    }

    public function destroy(string $contact): Response
    {
        $this->service->delete($this->contacts->findOrFail($contact));

        return response()->noContent();
    }
}
