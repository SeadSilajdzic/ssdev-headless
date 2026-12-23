<?php

namespace Ssdev\Headless\Features\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Ssdev\Headless\Support\Records\BelongsToUsers;

/**
 * A page or a blog post.
 *
 * @property int $id
 * @property EntryType $type
 * @property string $title
 * @property string $slug
 * @property ?string $excerpt
 * @property ?string $body
 * @property ?int $cover_id
 * @property ?int $menu_position
 * @property ?Carbon $published_at
 * @property ?int $author_id
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read ?Media $cover
 * @property-read ?User $author
 */
final class Entry extends Model
{
    use BelongsToUsers;

    protected $table = 'cms_entries';

    protected $fillable = ['title', 'slug', 'excerpt', 'body', 'cover_id', 'menu_position'];

    protected $casts = ['type' => EntryType::class, 'menu_position' => 'integer', 'published_at' => 'datetime'];

    /**
     * @return BelongsTo<Media, $this>
     */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsToUser('author_id');
    }

    /**
     * @return HasMany<Revision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class)->orderByDesc('id');
    }

    public function status(): EntryStatus
    {
        return match (true) {
            $this->published_at === null => EntryStatus::Draft,
            $this->published_at->isFuture() => EntryStatus::Scheduled,
            default => EntryStatus::Published,
        };
    }
}
