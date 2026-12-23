<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Crm\CrmPermission;
use Ssdev\Headless\Permissions\ActiveMembers;
use Ssdev\Headless\Support\Records\AssignableMember;

/**
 * A record someone is responsible for.
 */
abstract class SaveRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    abstract protected function currentOwner(): ?int;

    /**
     * @return list<mixed>
     */
    protected function ownerRules(ActiveMembers $members): array
    {
        return ['nullable', new AssignableMember($members, CrmPermission::View, $this->user(), $this->currentOwner())];
    }

    /**
     * Every field, so an update replaces the whole record and a field left out becomes empty.
     *
     * @param  list<string>  $names
     * @return array<string, mixed>
     */
    protected function fieldsNamed(array $names): array
    {
        $fields = [];

        foreach ($names as $name) {
            $fields[$name] = $this->validated($name);
        }

        return $fields;
    }
}
