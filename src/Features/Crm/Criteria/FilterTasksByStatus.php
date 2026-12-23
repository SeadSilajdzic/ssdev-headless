<?php

namespace Ssdev\Headless\Features\Crm\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Features\Crm\TaskStatus;
use Ssdev\Headless\Support\Records\RecordCriteria;

final class FilterTasksByStatus implements RecordCriteria
{
    public function __construct(private TaskStatus $status) {}

    public function apply(Builder $query): Builder
    {
        return match ($this->status) {
            TaskStatus::Open => $query->whereNull('completed_at'),
            TaskStatus::Completed => $query->whereNotNull('completed_at'),
        };
    }
}
