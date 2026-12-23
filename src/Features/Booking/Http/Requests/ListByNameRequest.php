<?php

namespace Ssdev\Headless\Features\Booking\Http\Requests;

use Ssdev\Headless\Support\Records\ListRecordsRequest;

/**
 * Services and providers, both listed and found by name.
 */
final class ListByNameRequest extends ListRecordsRequest
{
    protected function searchColumns(): array
    {
        return ['name'];
    }

    protected function sortColumns(): array
    {
        return ['name', 'created_at'];
    }
}
