<?php

namespace Ssdev\Headless\Features\Booking\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Booking\BookingClock;

final class AvailabilityRequest extends FormRequest
{
    private const DEFAULT_DAYS = 7;

    private const MAX_DAYS = 31;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'service' => ['required', 'integer'],
            'provider' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'days' => ['nullable', 'integer', 'between:1,'.self::MAX_DAYS],
        ];
    }

    public function serviceId(): int
    {
        return (int) $this->validated('service');
    }

    public function providerId(): ?int
    {
        return $this->filled('provider') ? (int) $this->validated('provider') : null;
    }

    public function from(BookingClock $clock): CarbonImmutable
    {
        return $this->filled('from') ? $clock->parse($this->validated('from')) : $clock->today();
    }

    public function days(): int
    {
        return (int) ($this->validated('days') ?? self::DEFAULT_DAYS);
    }
}
