<?php

namespace Ssdev\Headless\Support\Records;

use Illuminate\Database\Eloquent\Builder;

/**
 * Keeps the rows that point at one record, such as an owner, a company or a stage.
 */
final class FilterByColumn implements RecordCriteria
{
    public function __construct(private string $column, private int $id) {}

    public function apply(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn($this->column), $this->id);
    }
}
