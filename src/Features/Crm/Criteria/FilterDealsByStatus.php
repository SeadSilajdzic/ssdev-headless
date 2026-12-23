<?php

namespace Ssdev\Headless\Features\Crm\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Ssdev\Headless\Features\Crm\Stage;
use Ssdev\Headless\Features\Crm\StageType;

final class FilterDealsByStatus implements CrmCriteria
{
    public function __construct(private StageType $status) {}

    public function apply(Builder $query): Builder
    {
        return $query->whereIn($query->qualifyColumn('stage_id'), Stage::query()->where('type', $this->status)->select('id'));
    }
}
