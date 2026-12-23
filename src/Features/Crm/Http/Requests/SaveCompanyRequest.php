<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Ssdev\Headless\Features\Crm\Company;
use Ssdev\Headless\Permissions\ActiveMembers;

final class SaveCompanyRequest extends SaveRecordRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(ActiveMembers $members): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // Shown as a link, so nothing but a web address.
            'website' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'owner_id' => $this->ownerRules($members),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return $this->fieldsNamed(['name', 'website', 'email', 'phone', 'address', 'city', 'country', 'owner_id']);
    }

    protected function currentOwner(): ?int
    {
        $id = $this->route('company');

        return $id === null ? null : Company::query()->find($id)?->owner_id;
    }
}
