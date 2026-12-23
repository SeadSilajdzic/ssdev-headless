<?php

namespace Ssdev\Headless\Features\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Ssdev\Headless\Support\Records\BelongsToUsers;

/**
 * A text as it was before someone replaced it.
 *
 * @property int $id
 * @property string $title
 * @property ?string $excerpt
 * @property ?string $body
 * @property ?Carbon $created_at
 * @property-read ?User $replacedBy
 */
final class Revision extends Model
{
    use BelongsToUsers;

    public const UPDATED_AT = null;

    protected $table = 'cms_revisions';

    protected $fillable = ['title', 'excerpt', 'body', 'replaced_by_id'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function replacedBy(): BelongsTo
    {
        return $this->belongsToUser('replaced_by_id');
    }
}
