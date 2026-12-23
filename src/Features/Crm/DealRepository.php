<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;

final class DealRepository
{
    public function __construct(private RecordPaginator $paginator) {}

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Deal>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate($this->query(), $criteria, $perPage);
    }

    public function findOrFail(int|string $id): Deal
    {
        return $this->query()->findOrFail($id);
    }

    /**
     * Read again under a lock, so two people moving a deal at once do not both see the old stage.
     */
    public function findForUpdate(Deal $deal): Deal
    {
        return $this->query()->lockForUpdate()->findOrFail($deal->id);
    }

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return Collection<int, Deal>
     */
    public function first(array $criteria, int $limit): Collection
    {
        return $this->filtered($criteria)->limit($limit)->get();
    }

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return array<int, array{count: int, total: string}> keyed by stage
     */
    public function totalsByStage(array $criteria): array
    {
        $rows = $this->filtered($criteria)->toBase()->select('stage_id')->selectRaw('count(*) as deals_count, sum(amount) as deals_total')->groupBy('stage_id')->get();
        $totals = [];

        foreach ($rows as $row) {
            $totals[(int) $row->stage_id] = ['count' => (int) $row->deals_count, 'total' => number_format((float) $row->deals_total, 2, '.', '')];
        }

        return $totals;
    }

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return Builder<Deal>
     */
    private function filtered(array $criteria): Builder
    {
        $query = $this->query();

        foreach ($criteria as $criterion) {
            $query = $criterion->apply($query);
        }

        return $query;
    }

    /**
     * @return Builder<Deal>
     */
    private function query(): Builder
    {
        return Deal::query()->with(['owner', 'stage', 'contact', 'company']);
    }
}
