<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Illuminate\Validation\Rule;
use Ssdev\Headless\Features\Crm\Criteria\FilterDealsByStatus;
use Ssdev\Headless\Features\Crm\StageType;

final class ListDealsRequest extends ListOwnedRecordsRequest
{
    protected function searchColumns(): array
    {
        return ['title'];
    }

    protected function sortColumns(): array
    {
        return ['expected_close_on', 'title', 'amount', 'created_at'];
    }

    protected function filterRules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(StageType::class)],
            'stage' => ['nullable', 'integer'],
            'company' => ['nullable', 'integer'],
            'contact' => ['nullable', 'integer'],
        ];
    }

    protected function filterCriteria(): array
    {
        $criteria = $this->columnFilters(['stage' => 'stage_id', 'company' => 'company_id', 'contact' => 'contact_id']);

        if ($this->filled('status')) {
            $criteria[] = new FilterDealsByStatus(StageType::from($this->validated('status')));
        }

        return $criteria;
    }
}
