<?php

namespace Ssdev\Headless\Features\Cms\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Features\Cms\EntryStatus;
use Ssdev\Headless\Support\Records\RecordCriteria;

final class FilterByStatus implements RecordCriteria
{
    public function __construct(private EntryStatus $status) {}

    public function apply(Builder $query): Builder
    {
        $column = $query->qualifyColumn('published_at');

        return match ($this->status) {
            EntryStatus::Draft => $query->whereNull($column),
            EntryStatus::Scheduled => $query->where($column, '>', now()),
            EntryStatus::Published => $query->where($column, '<=', now()),
        };
    }
}
