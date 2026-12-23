<?php

namespace Ssdev\Headless\Features\Crm\Http;

use Illuminate\Http\Request;
use Ssdev\Headless\Features\Crm\Company;
use Ssdev\Headless\Features\Crm\Contact;

/**
 * Fills a new record's form from the page it was opened from, e.g. a contact's "New deal" button.
 */
final class RecordPresets
{
    /**
     * @return array{company: ?array{id: int, name: string}, contact: ?array{id: int, name: string}}
     */
    public function fromQuery(Request $request): array
    {
        $contact = $request->filled('contact') ? Contact::query()->with('company')->find($request->integer('contact')) : null;
        $company = $request->filled('company') ? Company::query()->find($request->integer('company')) : $contact?->company;

        return ['company' => $this->reference($company), 'contact' => $this->reference($contact)];
    }

    /**
     * @return ?array{id: int, name: string}
     */
    private function reference(Company|Contact|null $record): ?array
    {
        return $record === null ? null : ['id' => $record->id, 'name' => $record->name];
    }
}
