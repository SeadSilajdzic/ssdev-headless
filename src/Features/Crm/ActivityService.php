<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\User;
use Illuminate\Validation\ValidationException;

final class ActivityService
{
    /**
     * @param  array<string, mixed>  $fields
     */
    public function add(User $author, Company|Contact|Deal $subject, array $fields): Activity
    {
        $activity = new Activity($fields);

        if ($activity->isTask()) {
            $activity->assignee_id ??= $author->getKey();
        }

        $activity->author()->associate($author);
        $activity->subject()->associate($subject);
        $activity->save();

        return $activity;
    }

    public function complete(Activity $task): Activity
    {
        $this->ensureTask($task);
        $task->forceFill(['completed_at' => $task->completed_at ?? now()])->save();

        return $task;
    }

    public function reopen(Activity $task): Activity
    {
        $this->ensureTask($task);
        $task->forceFill(['completed_at' => null])->save();

        return $task;
    }

    public function delete(User $actor, Activity $activity): void
    {
        if (! $this->canDelete($actor, $activity)) {
            throw new AuthorizationException;
        }

        $activity->delete();
    }

    /**
     * People may take back what they wrote; anything else takes crm.delete.
     */
    public function canDelete(User $actor, Activity $activity): bool
    {
        if ($actor->can(CrmPermission::Delete->value)) {
            return true;
        }

        return (string) $activity->author_id === (string) $actor->getKey() && $actor->can(CrmPermission::Edit->value);
    }

    private function ensureTask(Activity $activity): void
    {
        if (! $activity->isTask()) {
            throw ValidationException::withMessages(['activity' => __('headless::crm.activities.errors.not_a_task')]);
        }
    }
}
