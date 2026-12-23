<?php

namespace Ssdev\Headless\Features\Shop\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Features\Shop\Variant;
use Ssdev\Headless\Support\Records\RecordCriteria;

/**
 * By the cheapest variant, which is the price a list shows.
 */
final class SortByPrice implements RecordCriteria
{
    public function __construct(private string $direction) {}

    public function apply(Builder $query): Builder
    {
        $price = Variant::query()->selectRaw('min(price)')->whereColumn('product_id', $query->qualifyColumn('id'));

        return $query->orderBy($price, $this->direction)->orderByDesc('id');
    }
}
