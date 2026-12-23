<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;
use Ssdev\Headless\Support\Records\SortRecords;

final class ActivityRepository
{
    private const RELATIONS = ['author', 'assignee', 'subject'];

    public const PAGE_NAME = 'activities_page';

    public function __construct(private RecordPaginator $paginator) {}

    /**
     * @return LengthAwarePaginator<int, Activity>
     */
    public function of(Company|Contact|Deal $subject, ?int $perPage = null, string $pageName = self::PAGE_NAME): LengthAwarePaginator
    {
        $query = Activity::query()->with(self::RELATIONS)
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey());

        return $this->paginator->paginate($query, [new SortRecords('created_at', SortRecords::DESCENDING)], $perPage, $pageName);
    }

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Activity>
     */
    public function tasks(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate(Activity::query()->with(self::RELATIONS)->where('type', ActivityType::Task), $criteria, $perPage);
    }

    public function findOrFail(int|string $id): Activity
    {
        return Activity::query()->with(self::RELATIONS)->findOrFail($id);
    }

    public function subject(ActivitySubject $type, int $id): Company|Contact|Deal
    {
        return $type->model()::query()->findOrFail($id);
    }

    public function deleteOf(Company|Contact|Deal $subject): void
    {
        $subject->activities()->delete();
    }
}
