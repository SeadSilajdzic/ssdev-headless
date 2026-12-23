<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

final class StageService
{
    public const MAX_STAGES = 20;

    public function __construct(
        private StageRepository $stages,
        private ConnectionInterface $database,
    ) {}

    public function create(string $name, StageType $type): Stage
    {
        $stages = $this->stages->all();

        if ($stages->count() >= self::MAX_STAGES) {
            throw ValidationException::withMessages(['name' => __('headless::crm.stages.errors.limit', ['max' => self::MAX_STAGES])]);
        }

        return Stage::query()->create(['name' => $name, 'type' => $type, 'position' => (int) $stages->max('position') + 1]);
    }

    public function rename(Stage $stage, string $name): Stage
    {
        $stage->update(['name' => $name]);

        return $stage;
    }

    /**
     * Stages missing from the list keep their order behind the listed ones.
     *
     * @param  list<int>  $ids
     */
    public function reorder(array $ids): void
    {
        $this->database->transaction(function () use ($ids): void {
            $position = array_flip($ids);

            $this->stages->all()
                ->sortBy(fn (Stage $stage) => $position[$stage->id] ?? count($ids) + $stage->position)
                ->values()
                ->each(fn (Stage $stage, int $index) => $stage->update(['position' => $index + 1]));
        });
    }

    public function delete(Stage $stage): void
    {
        if ($stage->deals()->exists()) {
            throw ValidationException::withMessages(['stage' => __('headless::crm.stages.errors.in_use')]);
        }

        if ($this->stages->all()->where('type', $stage->type)->count() === 1) {
            throw ValidationException::withMessages(['stage' => __('headless::crm.stages.errors.last_of_type')]);
        }

        $stage->delete();
    }
}
