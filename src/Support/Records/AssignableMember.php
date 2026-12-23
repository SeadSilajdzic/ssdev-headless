<?php

namespace Ssdev\Headless\Support\Records;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Auth\User;
use Ssdev\Headless\Permissions\ActiveMembers;
use Ssdev\Headless\Permissions\HeadlessPermission;

/**
 * Someone the record may be given to. Whoever has it already may keep it, also after losing the permission.
 */
final class AssignableMember implements ValidationRule
{
    public function __construct(private ActiveMembers $members, private HeadlessPermission $permission, private User $actor, private ?int $current = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            $fail('validation.exists')->translate();

            return;
        }

        if ((int) $value !== $this->current && ! $this->members->with($this->permission, $this->actor)->contains(fn (User $member) => (int) $member->getKey() === (int) $value)) {
            $fail('validation.exists')->translate();
        }
    }
}
