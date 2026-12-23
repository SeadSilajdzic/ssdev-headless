<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Support\Records\ReadsWholeRecord;

final class SaveShippingMethodRequest extends FormRequest
{
    use ReadsWholeRecord;

    // Leaves room in the totals for many of the most expensive product.
    public const MAX_AMOUNT = 999999;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:'.self::MAX_AMOUNT],
            'free_from' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.self::MAX_AMOUNT],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return [...$this->fieldsNamed(['name', 'price', 'free_from']), 'is_active' => $this->boolean('is_active', true)];
    }
}
