<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Http\Request;
use Ssdev\Headless\Features\Crm\Criteria\CrmCriteria;
use Ssdev\Headless\Features\Crm\Criteria\FilterByColumn;
use Ssdev\Headless\Features\Crm\Criteria\SortRecords;
use Ssdev\Headless\Features\Crm\Http\Resources\DealResource;
use Ssdev\Headless\Features\Crm\Http\Resources\StageResource;

final class DealBoard
{
    // A stage such as "won" only grows; the list shows the rest.
    private const DEALS_PER_STAGE = 50;

    public function __construct(
        private DealRepository $deals,
        private StageRepository $stages,
    ) {}

    /**
     * @param  list<CrmCriteria>  $criteria
     * @return list<array{stage: array<string, mixed>, count: int, total: string, deals: array<mixed>}>
     */
    public function columns(Request $request, array $criteria): array
    {
        $totals = $this->deals->totalsByStage($criteria);
        $columns = [];

        foreach ($this->stages->all() as $stage) {
            $order = new SortRecords($stage->type === StageType::Open ? 'expected_close_on' : 'closed_at', $stage->type === StageType::Open ? SortRecords::ASCENDING : SortRecords::DESCENDING);
            $deals = $this->deals->first([...$criteria, new FilterByColumn('stage_id', $stage->id), $order], self::DEALS_PER_STAGE);

            $columns[] = [
                'stage' => StageResource::make($stage)->resolve($request),
                'count' => $totals[$stage->id]['count'] ?? 0,
                'total' => $totals[$stage->id]['total'] ?? '0.00',
                'deals' => DealResource::collection($deals)->resolve($request),
            ];
        }

        return $columns;
    }
}
