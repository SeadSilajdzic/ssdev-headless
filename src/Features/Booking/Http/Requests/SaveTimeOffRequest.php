<?php

namespace Ssdev\Headless\Features\Booking\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\Provider;
use Ssdev\Headless\Support\Records\ExistingRecord;
use Ssdev\Headless\Support\Records\ReadsWholeRecord;

final class SaveTimeOffRequest extends FormRequest
{
    use ReadsWholeRecord;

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
            'provider_id' => ['nullable', new ExistingRecord(Provider::class)],
            'starts_at' => ['required', 'date', 'after:2000-01-01', 'before:2100-01-01'],
            'ends_at' => ['required', 'date', 'after:starts_at', 'before:2100-01-01'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(BookingClock $clock): array
    {
        return [
            ...$this->fieldsNamed(['provider_id', 'reason']),
            'starts_at' => $clock->stored($clock->parse($this->validated('starts_at'))),
            'ends_at' => $clock->stored($clock->parse($this->validated('ends_at'))),
        ];
    }
}
