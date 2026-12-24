<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;
use Ssdev\Headless\Support\TextSearch;

final class ContactRepository
{
    private const SUGGESTIONS = 20;

    public function __construct(private RecordPaginator $paginator) {}

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Contact>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate($this->query(), $criteria, $perPage);
    }

    public function findOrFail(int|string $id): Contact
    {
        return $this->query()->findOrFail($id);
    }

    /**
     * Matches for a picker, by name.
     *
     * @return Collection<int, Contact>
     */
    public function suggest(string $search): Collection
    {
        return TextSearch::apply(Contact::query(), ['name'], $search)->orderBy('name')->limit(self::SUGGESTIONS)->get(['id', 'name']);
    }

    public function hasEmail(string $email): bool
    {
        return Contact::query()->whereRaw('lower(email) = ?', [Str::lower($email)])->exists();
    }

    public function hasPhone(string $phone): bool
    {
        return Contact::query()->where('phone', $phone)->exists();
    }

    /**
     * @return Builder<Contact>
     */
    private function query(): Builder
    {
        return Contact::query()->with(['owner', 'company']);
    }
}
