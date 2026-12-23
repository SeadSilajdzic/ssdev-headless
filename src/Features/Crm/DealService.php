<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Auth\User;
use Ssdev\Headless\Features\Crm\Events\DealStageChanged;

final class DealService
{
    public function __construct(
        private DealRepository $deals,
        private StageRepository $stages,
        private ActivityRepository $activities,
        private ConnectionInterface $database,
        private Dispatcher $events,
    ) {}

    /**
     * @param  array<string, mixed>  $fields
     */
    public function create(array $fields, ?int $stageId): Deal
    {
        $stage = $stageId === null ? $this->stages->firstOpen() : $this->stages->findOrFail($stageId);
        $deal = new Deal($fields);
        $this->place($deal, $stage);
        $deal->save();

        return $deal;
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function update(Deal $deal, array $fields): Deal
    {
        $deal->update($fields);

        return $deal;
    }

    public function move(User $actor, Deal $deal, int $stageId): Deal
    {
        return $this->database->transaction(function () use ($actor, $deal, $stageId): Deal {
            $deal = $this->deals->findForUpdate($deal);
            $from = $deal->stage;
            $to = $this->stages->findOrFail($stageId);

            if ($from->is($to)) {
                return $deal;
            }

            $this->place($deal, $to);
            $deal->save();
            $this->events->dispatch(new DealStageChanged($deal, $from, $to, $actor));

            return $deal;
        });
    }

    public function delete(Deal $deal): void
    {
        $this->database->transaction(function () use ($deal): void {
            $this->activities->deleteOf($deal);
            $deal->delete();
        });
    }

    private function place(Deal $deal, Stage $stage): void
    {
        $deal->stage()->associate($stage);
        $deal->closed_at = $stage->type === StageType::Open ? null : ($deal->closed_at ?? now());
    }
}
