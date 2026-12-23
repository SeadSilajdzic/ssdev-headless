<?php

namespace Ssdev\Headless\Features\Cms;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;

final class MediaRepository
{
    public function __construct(private RecordPaginator $paginator) {}

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Media>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate(Media::query(), $criteria, $perPage);
    }

    public function findOrFail(int|string $id): Media
    {
        return Media::query()->findOrFail($id);
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Media> keyed by id
     */
    public function findMany(array $ids): Collection
    {
        return Media::query()->whereKey($ids)->get()->keyBy('id');
    }
}
