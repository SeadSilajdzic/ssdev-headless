<?php

namespace Ssdev\Headless\Features\Booking\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Booking\BookingClock;

final class ShowScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['date' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01']];
    }

    public function day(BookingClock $clock): CarbonImmutable
    {
        return $this->filled('date') ? $clock->parse($this->validated('date')) : $clock->today();
    }
}
