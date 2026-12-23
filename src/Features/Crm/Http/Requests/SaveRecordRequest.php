<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Crm\CrmPermission;
use Ssdev\Headless\Permissions\ActiveMembers;
use Ssdev\Headless\Support\Records\AssignableMember;
use Ssdev\Headless\Support\Records\ReadsWholeRecord;

/**
 * A record someone is responsible for.
 */
abstract class SaveRecordRequest extends FormRequest
{
    use ReadsWholeRecord;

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
}
