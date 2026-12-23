<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Illuminate\Validation\Rule;
use Ssdev\Headless\Features\Shop\Criteria\FilterByPayment;
use Ssdev\Headless\Features\Shop\Criteria\FilterByStatus;
use Ssdev\Headless\Features\Shop\Criteria\SearchOrders;
use Ssdev\Headless\Features\Shop\OrderStatus;
use Ssdev\Headless\Support\Records\ListRecordsRequest;
use Ssdev\Headless\Support\Records\SortRecords;

final class ListOrdersRequest extends ListRecordsRequest
{
    protected function searchColumns(): array
    {
        return [];
    }

    protected function sortColumns(): array
    {
        return ['number', 'customer_name', 'total'];
    }

    protected function defaultDirection(): string
    {
        return SortRecords::DESCENDING;
    }

    protected function filterRules(): array
    {
        return ['status' => ['nullable', Rule::enum(OrderStatus::class)], 'payment' => ['nullable', Rule::in(FilterByPayment::OPTIONS)]];
    }

    public function criteria(): array
    {
        $criteria = [];

        if ($this->filled('search')) {
            $criteria[] = new SearchOrders((string) $this->validated('search'));
        }

        if ($this->filled('status')) {
            $criteria[] = new FilterByStatus(OrderStatus::from($this->validated('status')));
        }

        if ($this->filled('payment')) {
            $criteria[] = new FilterByPayment($this->validated('payment'));
        }

        return $criteria;
    }
}
