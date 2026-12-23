<?php

namespace Ssdev\Headless\Features\Booking\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\CustomerDetails;

/**
 * A booking by a customer, who needs no account.
 */
final class BookAppointmentRequest extends FormRequest
{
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
            'service_id' => ['required', 'integer'],
            // Without a provider the least busy one gets the appointment.
            'provider_id' => ['nullable', 'integer'],
            'starts_at' => ['required', 'date'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function serviceId(): int
    {
        return (int) $this->validated('service_id');
    }

    public function providerId(): ?int
    {
        return $this->filled('provider_id') ? (int) $this->validated('provider_id') : null;
    }

    public function startsAt(BookingClock $clock): CarbonImmutable
    {
        return $clock->parse($this->validated('starts_at'));
    }

    public function customer(): CustomerDetails
    {
        return new CustomerDetails($this->validated('name'), $this->validated('email'), $this->validated('phone'), $this->validated('note'));
    }
}
