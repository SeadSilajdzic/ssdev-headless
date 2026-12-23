<?php

namespace Ssdev\Headless\Features\Crm\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Auth\User;
use Ssdev\Headless\Features\Crm\CrmMembers;

/**
 * Someone the record may be given to. Whoever has it already may keep it, also after losing access to the CRM.
 */
final class AssignableMember implements ValidationRule
{
    public function __construct(private CrmMembers $members, private User $actor, private ?int $current = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            $fail('validation.exists')->translate();

            return;
        }

        if ((int) $value !== $this->current && ! $this->members->all($this->actor)->contains(fn (User $member) => (int) $member->getKey() === (int) $value)) {
            $fail('validation.exists')->translate();
        }
    }
}
