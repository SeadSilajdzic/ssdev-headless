<?php

namespace Ssdev\Headless\Features\Booking\Http\Requests;

use Illuminate\Validation\Rule;
use Ssdev\Headless\Features\Booking\AppointmentStatus;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\Criteria\FilterByStatus;
use Ssdev\Headless\Features\Booking\Criteria\StartsWithin;
use Ssdev\Headless\Support\Records\ListRecordsRequest;
use Ssdev\Headless\Support\Records\SortRecords;

final class ListAppointmentsRequest extends ListRecordsRequest
{
    protected function searchColumns(): array
    {
        return ['customer_name', 'customer_email', 'customer_phone'];
    }

    protected function sortColumns(): array
    {
        return ['starts_at', 'customer_name', 'created_at'];
    }

    protected function defaultDirection(): string
    {
        return SortRecords::DESCENDING;
    }

    protected function filterRules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(AppointmentStatus::class)],
            'service' => ['nullable', 'integer'],
            'provider' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    protected function filterCriteria(): array
    {
        $clock = app(BookingClock::class);
        $criteria = $this->columnFilters(['service' => 'service_id', 'provider' => 'provider_id']);
        $criteria[] = new StartsWithin(
            $this->filled('from') ? $clock->stored($clock->parse($this->validated('from'))) : null,
            $this->filled('to') ? $clock->stored($clock->parse($this->validated('to'))->addDay()) : null,
        );

        if ($this->filled('status')) {
            $criteria[] = new FilterByStatus(AppointmentStatus::from($this->validated('status')));
        }

        return $criteria;
    }
}
