<?php

namespace Ssdev\Headless\Support\Records;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Ssdev\Headless\Support\PageSize;

final class RecordPaginator
{
    public function __construct(private PageSize $pageSize) {}

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(Builder $query, array $criteria, ?int $perPage = null, string $pageName = 'page'): LengthAwarePaginator
    {
        foreach ($criteria as $criterion) {
            $query = $criterion->apply($query);
        }

        return $query->paginate($this->pageSize->limit($perPage ?? $this->pageSize->default()), pageName: $pageName);
    }
}
