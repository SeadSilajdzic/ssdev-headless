<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Ssdev\Headless\Features\Crm\Company;
use Ssdev\Headless\Features\Crm\Contact;
use Ssdev\Headless\Permissions\ActiveMembers;
use Ssdev\Headless\Support\Records\ExistingRecord;

final class SaveContactRequest extends SaveRecordRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(ActiveMembers $members): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'company_id' => ['nullable', new ExistingRecord(Company::class)],
            'owner_id' => $this->ownerRules($members),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return $this->fieldsNamed(['name', 'email', 'phone', 'job_title', 'company_id', 'owner_id']);
    }

    protected function currentOwner(): ?int
    {
        $id = $this->route('contact');

        return $id === null ? null : Contact::query()->find($id)?->owner_id;
    }
}
