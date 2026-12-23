<?php

namespace Ssdev\Headless\Features\Crm\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Unlike Laravel's exists rule it asks the model, so a record of another tenant does not count.
 */
final class ExistingRecord implements ValidationRule
{
    /**
     * @param  class-string<Model>  $model
     */
    public function __construct(private string $model) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false || ! $this->model::query()->whereKey((int) $value)->exists()) {
            $fail('validation.exists')->translate();
        }
    }
}
