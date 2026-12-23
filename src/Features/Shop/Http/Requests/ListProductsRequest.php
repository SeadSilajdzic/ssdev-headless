<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Illuminate\Validation\Rule;
use Ssdev\Headless\Features\Shop\Criteria\SoldOut;
use Ssdev\Headless\Support\Records\ListRecordsRequest;

final class ListProductsRequest extends ListRecordsRequest
{
    private const SOLD_OUT = 'sold_out';

    protected function searchColumns(): array
    {
        return ['name'];
    }

    protected function sortColumns(): array
    {
        return ['name', 'created_at'];
    }

    protected function filterRules(): array
    {
        return ['category' => ['nullable', 'integer'], 'stock' => ['nullable', Rule::in([self::SOLD_OUT])]];
    }

    protected function filterCriteria(): array
    {
        $criteria = $this->columnFilters(['category' => 'category_id']);

        return $this->filled('stock') ? [...$criteria, new SoldOut] : $criteria;
    }
}
