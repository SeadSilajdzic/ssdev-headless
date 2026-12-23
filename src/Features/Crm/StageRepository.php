<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Database\Eloquent\Collection;

final class StageRepository
{
    private const DEFAULTS = [
        'lead' => StageType::Open,
        'qualified' => StageType::Open,
        'proposal' => StageType::Open,
        'negotiation' => StageType::Open,
        'won' => StageType::Won,
        'lost' => StageType::Lost,
    ];

    /**
     * The first call creates the default stages; every tenant gets its own this way, also one created before the CRM.
     *
     * @return Collection<int, Stage>
     */
    public function all(): Collection
    {
        $stages = $this->ordered();

        if ($stages->isNotEmpty()) {
            return $stages;
        }

        foreach (array_keys(self::DEFAULTS) as $position => $key) {
            // Another request may be doing the same; the unique name keeps one of each.
            Stage::query()->createOrFirst(['name' => __("headless::crm.stages.defaults.{$key}")], ['type' => self::DEFAULTS[$key], 'position' => $position + 1]);
        }

        return $this->ordered();
    }

    public function findOrFail(int|string $id): Stage
    {
        return Stage::query()->findOrFail($id);
    }

    public function firstOpen(): Stage
    {
        return $this->all()->firstOrFail(fn (Stage $stage) => $stage->type === StageType::Open);
    }

    /**
     * @return Collection<int, Stage>
     */
    private function ordered(): Collection
    {
        return Stage::query()->orderBy('position')->orderBy('id')->get();
    }
}
