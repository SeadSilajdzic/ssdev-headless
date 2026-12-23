<?php

namespace Ssdev\Headless\Features\Crm\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Support\TextSearch;

final class SearchRecords implements CrmCriteria
{
    /**
     * @param  list<string>  $columns
     */
    public function __construct(private string $search, private array $columns) {}

    public function apply(Builder $query): Builder
    {
        return TextSearch::apply($query, $this->columns, $this->search);
    }
}
