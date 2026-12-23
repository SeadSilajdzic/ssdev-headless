<?php

namespace Ssdev\Headless\Features\Booking\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\CustomerDetails;
use Ssdev\Headless\Features\Booking\Provider;
use Ssdev\Headless\Features\Booking\Service;
use Ssdev\Headless\Support\Records\ExistingRecord;

/**
 * An appointment staff enter, for example during a phone call, so only the customer's name is needed.
 */
final class SaveAppointmentRequest extends FormRequest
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
        return [
            'service_id' => ['required', new ExistingRecord(Service::class)],
            'provider_id' => ['required', new ExistingRecord(Provider::class)],
            'starts_at' => ['required', 'date', 'after:2000-01-01', 'before:2100-01-01'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'string', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function serviceId(): int
    {
        return (int) $this->validated('service_id');
    }

    public function providerId(): int
    {
        return (int) $this->validated('provider_id');
    }

    public function startsAt(BookingClock $clock): CarbonImmutable
    {
        return $clock->parse($this->validated('starts_at'));
    }

    public function customer(): CustomerDetails
    {
        return new CustomerDetails($this->validated('customer_name'), $this->validated('customer_email'), $this->validated('customer_phone'), $this->validated('note'));
    }
}
