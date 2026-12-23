<?php

namespace Ssdev\Headless\Features\Shop\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\TextSearch;

/**
 * Finds an order by its number, or by the customer.
 */
final class SearchOrders implements RecordCriteria
{
    private const HIGHEST_NUMBER = 4294967295;

    public function __construct(private string $search) {}

    public function apply(Builder $query): Builder
    {
        $number = ltrim(trim($this->search), '#');

        if (ctype_digit($number) && (float) $number <= self::HIGHEST_NUMBER) {
            return $query->where(fn (Builder $either) => TextSearch::apply($either, ['phone'], $number)->orWhere('number', (int) $number));
        }

        return TextSearch::apply($query, ['customer_name', 'email', 'phone'], $this->search);
    }
}
