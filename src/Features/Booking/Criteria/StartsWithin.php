<?php

namespace Ssdev\Headless\Features\Booking\Criteria;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Support\Records\RecordCriteria;

/**
 * Both ends are optional; they must already be in the timezone the database keeps.
 */
final class StartsWithin implements RecordCriteria
{
    public function __construct(private ?CarbonImmutable $from, private ?CarbonImmutable $before) {}

    public function apply(Builder $query): Builder
    {
        $column = $query->qualifyColumn('starts_at');

        return $query
            ->when($this->from, fn (Builder $query, CarbonImmutable $from) => $query->where($column, '>=', $from))
            ->when($this->before, fn (Builder $query, CarbonImmutable $before) => $query->where($column, '<', $before));
    }
}
