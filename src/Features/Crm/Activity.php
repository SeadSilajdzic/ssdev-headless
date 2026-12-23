<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Ssdev\Headless\Support\Records\BelongsToUsers;

/**
 * @property int $id
 * @property string $subject_type
 * @property int $subject_id
 * @property ?int $author_id
 * @property ?int $assignee_id
 * @property ActivityType $type
 * @property string $body
 * @property ?Carbon $due_on
 * @property ?Carbon $completed_at
 * @property ?Carbon $created_at
 * @property-read ?User $author
 * @property-read ?User $assignee
 * @property-read Company|Contact|Deal|null $subject
 */
final class Activity extends Model
{
    use BelongsToUsers;

    protected $table = 'crm_activities';

    protected $fillable = ['type', 'body', 'assignee_id', 'due_on'];

    protected $casts = ['type' => ActivityType::class, 'due_on' => 'date', 'completed_at' => 'datetime'];

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsToUser('author_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsToUser('assignee_id');
    }

    public function isTask(): bool
    {
        return $this->type === ActivityType::Task;
    }
}
