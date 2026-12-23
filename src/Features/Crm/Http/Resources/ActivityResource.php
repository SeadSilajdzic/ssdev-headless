<?php

namespace Ssdev\Headless\Features\Crm\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Crm\Activity;
use Ssdev\Headless\Features\Crm\ActivityService;
use Ssdev\Headless\Features\Crm\ActivitySubject;
use Ssdev\Headless\Features\Crm\Deal;
use Ssdev\Headless\Support\Records\ReferenceResource;

/**
 * @property Activity $resource
 */
final class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $activity = $this->resource;
        $actor = $request->user();

        return [
            'id' => $activity->id,
            'type' => $activity->type->value,
            'body' => $activity->body,
            'subject' => [
                'type' => ActivitySubject::fromMorphKey($activity->subject_type)->value,
                'id' => $activity->subject_id,
                'name' => $activity->subject instanceof Deal ? $activity->subject->title : $activity->subject?->name,
            ],
            'author' => ReferenceResource::inline($activity->author),
            'assignee' => ReferenceResource::inline($activity->assignee),
            'due_on' => $activity->due_on?->toDateString(),
            'overdue' => $activity->completed_at === null && $activity->due_on !== null && $activity->due_on->isBefore(today()),
            'completed_at' => $activity->completed_at?->toIso8601String(),
            'can_delete' => $actor !== null && app(ActivityService::class)->canDelete($actor, $activity),
            'created_at' => $activity->created_at?->toIso8601String(),
        ];
    }
}
