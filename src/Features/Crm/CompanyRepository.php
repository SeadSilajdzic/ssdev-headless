<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;
use Ssdev\Headless\Support\TextSearch;

final class CompanyRepository
{
    private const SUGGESTIONS = 20;

    public function __construct(private RecordPaginator $paginator) {}

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Company>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate($this->query(), $criteria, $perPage);
    }

    public function findOrFail(int|string $id): Company
    {
        return $this->query()->findOrFail($id);
    }

    /**
     * Matches for a picker, by name.
     *
     * @return Collection<int, Company>
     */
    public function suggest(string $search): Collection
    {
        return TextSearch::apply(Company::query(), ['name'], $search)->orderBy('name')->limit(self::SUGGESTIONS)->get(['id', 'name']);
    }

    /**
     * @return Builder<Company>
     */
    private function query(): Builder
    {
        return Company::query()->with(['owner']);
    }
}
