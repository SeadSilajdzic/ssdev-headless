<?php

namespace Ssdev\Headless\Features\Booking\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Support\Records\ReadsWholeRecord;

final class SaveServiceRequest extends FormRequest
{
    use ReadsWholeRecord;

    private const MINUTES_IN_DAY = 1440;

    private const MAX_PRICE = 9999999999;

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
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:'.self::MINUTES_IN_DAY],
            'buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:'.self::MINUTES_IN_DAY],
            'price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.self::MAX_PRICE],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return [
            ...$this->fieldsNamed(['name', 'description', 'duration_minutes', 'price']),
            'buffer_minutes' => $this->validated('buffer_minutes') ?? 0,
            'is_active' => $this->boolean('is_active', true),
        ];
    }
}
