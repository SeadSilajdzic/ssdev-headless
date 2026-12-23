<?php

namespace Ssdev\Headless\Features\Crm\Criteria;

use Illuminate\Database\Eloquent\Builder;

final class SortRecords implements CrmCriteria
{
    public const ASCENDING = 'asc';

    public const DESCENDING = 'desc';

    public const DIRECTIONS = [self::ASCENDING, self::DESCENDING];

    public function __construct(private string $column, private string $direction = self::ASCENDING) {}

    public function apply(Builder $query): Builder
    {
        $column = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn($this->column));

        // Databases disagree on where empty values go, so they always come last.
        return $query->orderByRaw("case when {$column} is null then 1 else 0 end")->orderBy($this->column, $this->direction)->orderByDesc('id');
    }
}
