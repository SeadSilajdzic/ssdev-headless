<?php

namespace Ssdev\Headless\Features\Shop\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Support\Records\RecordCriteria;

/**
 * Products with at least one variant that ran out.
 */
final class SoldOut implements RecordCriteria
{
    public function apply(Builder $query): Builder
    {
        return $query->whereHas('variants', fn (Builder $variants) => $variants->where('stock', 0));
    }
}
