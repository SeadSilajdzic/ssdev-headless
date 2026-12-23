<?php

namespace Ssdev\Headless\Features\Cms\Http\Requests;

use Ssdev\Headless\Support\Records\ListRecordsRequest;
use Ssdev\Headless\Support\Records\SortRecords;

final class ListMediaRequest extends ListRecordsRequest
{
    protected function searchColumns(): array
    {
        return ['name', 'alt'];
    }

    protected function sortColumns(): array
    {
        return ['created_at', 'name'];
    }

    protected function defaultDirection(): string
    {
        return SortRecords::DESCENDING;
    }
}
