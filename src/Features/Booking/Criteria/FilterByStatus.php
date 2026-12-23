<?php

namespace Ssdev\Headless\Features\Booking\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Features\Booking\AppointmentStatus;
use Ssdev\Headless\Support\Records\RecordCriteria;

final class FilterByStatus implements RecordCriteria
{
    public function __construct(private AppointmentStatus $status) {}

    public function apply(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('status'), $this->status);
    }
}
