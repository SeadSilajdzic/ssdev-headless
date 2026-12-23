<?php

namespace Ssdev\Headless\Features\Cms\Http\Requests;

use Illuminate\Validation\Rule;
use Ssdev\Headless\Features\Cms\Criteria\FilterByStatus;
use Ssdev\Headless\Features\Cms\EntryStatus;
use Ssdev\Headless\Support\Records\ListRecordsRequest;
use Ssdev\Headless\Support\Records\SortRecords;

final class ListEntriesRequest extends ListRecordsRequest
{
    protected function searchColumns(): array
    {
        return ['title', 'body'];
    }

    protected function sortColumns(): array
    {
        return ['updated_at', 'title', 'published_at'];
    }

    protected function defaultDirection(): string
    {
        return $this->filled('sort') ? SortRecords::ASCENDING : SortRecords::DESCENDING;
    }

    protected function filterRules(): array
    {
        return ['status' => ['nullable', Rule::enum(EntryStatus::class)]];
    }

    protected function filterCriteria(): array
    {
        return $this->filled('status') ? [new FilterByStatus(EntryStatus::from($this->validated('status')))] : [];
    }
}
