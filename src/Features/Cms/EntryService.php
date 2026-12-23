<?php

namespace Ssdev\Headless\Features\Cms;

use Carbon\CarbonInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Ssdev\Headless\Support\Records\UniqueSlug;

final class EntryService
{
    public const MAX_REVISIONS = 20;

    private const TEXT = ['title', 'excerpt', 'body'];

    public function __construct(
        private UniqueSlug $slugs,
        private ConnectionInterface $database,
    ) {}

    /**
     * @param  array<string, mixed>  $fields
     */
    public function create(EntryType $type, array $fields, User $author): Entry
    {
        $entry = new Entry;
        $entry->type = $type;
        $entry->author_id = $author->getKey();
        $this->fill($entry, $fields)->save();

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function update(Entry $entry, array $fields, User $editor): Entry
    {
        return $this->database->transaction(function () use ($entry, $fields, $editor): Entry {
            $before = $entry->only(self::TEXT);
            $this->fill($entry, $fields);

            if ($entry->isDirty(self::TEXT)) {
                $entry->revisions()->create([...$before, 'replaced_by_id' => $editor->getKey()]);
                $this->forgetOldRevisions($entry);
            }

            $entry->save();

            return $entry;
        });
    }

    public function restore(Entry $entry, Revision $revision, User $editor): Entry
    {
        return $this->update($entry, [...$entry->only(['slug', 'cover_id', 'menu_position']), ...$revision->only(self::TEXT)], $editor);
    }

    public function publish(Entry $entry, CarbonInterface $at): Entry
    {
        // Eloquent stores the wall clock as it is, so it has to be the application's.
        $entry->published_at = Carbon::instance($at)->setTimezone((string) config('app.timezone'));
        $entry->save();

        return $entry;
    }

    public function unpublish(Entry $entry): Entry
    {
        $entry->published_at = null;
        $entry->save();

        return $entry;
    }

    public function delete(Entry $entry): void
    {
        $this->database->transaction(function () use ($entry): void {
            // Explicit, so it does not depend on the database enforcing the foreign key.
            $entry->revisions()->delete();
            $entry->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function fill(Entry $entry, array $fields): Entry
    {
        // Without an address the entry keeps the one it has, as others may link to it.
        $address = $fields['slug'] ?? $entry->slug ?? $fields['title'];

        return $entry->fill([...$fields, 'slug' => $this->slugs->make(Entry::class, $address, $entry->type->value, $entry->id, ['type' => $entry->type])]);
    }

    private function forgetOldRevisions(Entry $entry): void
    {
        $kept = $entry->revisions()->limit(self::MAX_REVISIONS)->pluck('id');

        $entry->revisions()->whereNotIn('id', $kept)->delete();
    }
}
