<?php

namespace Ssdev\Headless\Features\Shop\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Support\Records\RecordCriteria;

final class FilterByPayment implements RecordCriteria
{
    public const PAID = 'paid';

    public const UNPAID = 'unpaid';

    public const OPTIONS = [self::PAID, self::UNPAID];

    public function __construct(private string $payment) {}

    public function apply(Builder $query): Builder
    {
        return $query->whereNull($query->qualifyColumn('paid_at'), not: $this->payment === self::PAID);
    }
}
