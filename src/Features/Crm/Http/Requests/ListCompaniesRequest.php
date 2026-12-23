<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

final class ListCompaniesRequest extends ListOwnedRecordsRequest
{
    protected function searchColumns(): array
    {
        return ['name', 'email', 'city'];
    }

    protected function sortColumns(): array
    {
        return ['name', 'created_at'];
    }
}
