<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

final class ListContactsRequest extends ListOwnedRecordsRequest
{
    protected function searchColumns(): array
    {
        return ['name', 'email', 'phone'];
    }

    protected function sortColumns(): array
    {
        return ['name', 'created_at'];
    }

    protected function filterRules(): array
    {
        return ['company' => ['nullable', 'integer']];
    }

    protected function filterCriteria(): array
    {
        return $this->columnFilters(['company' => 'company_id']);
    }
}
