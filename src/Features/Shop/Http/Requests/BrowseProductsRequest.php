<?php

namespace Ssdev\Headless\Features\Shop\Http\Requests;

use Ssdev\Headless\Features\Shop\Criteria\InCategory;
use Ssdev\Headless\Features\Shop\Criteria\SortByPrice;
use Ssdev\Headless\Support\Records\ListRecordsRequest;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\SortRecords;

/**
 * The catalog as customers see it, who need no account.
 */
final class BrowseProductsRequest extends ListRecordsRequest
{
    private const PRICE = 'price';

    public function authorize(): bool
    {
        return true;
    }

    protected function searchColumns(): array
    {
        return ['name', 'description'];
    }

    protected function sortColumns(): array
    {
        return ['created_at', 'name', self::PRICE];
    }

    protected function defaultDirection(): string
    {
        return $this->filled('sort') ? SortRecords::ASCENDING : SortRecords::DESCENDING;
    }

    protected function filterRules(): array
    {
        return ['category' => ['nullable', 'string', 'max:255']];
    }

    protected function filterCriteria(): array
    {
        return $this->filled('category') ? [new InCategory((string) $this->validated('category'))] : [];
    }

    public function ordering(): RecordCriteria
    {
        return $this->validated('sort') === self::PRICE ? new SortByPrice($this->validated('direction') ?? $this->defaultDirection()) : $this->order();
    }
}
