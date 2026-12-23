<?php

namespace Ssdev\Headless\Features\Shop\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Features\Shop\OrderStatus;
use Ssdev\Headless\Support\Records\RecordCriteria;

final class FilterByStatus implements RecordCriteria
{
    public function __construct(private OrderStatus $status) {}

    public function apply(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('status'), $this->status);
    }
}
