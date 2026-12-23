<?php

namespace Ssdev\Headless\Support\Records;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Turns names into the part of the address that is unique among the records of one kind.
 */
final class UniqueSlug
{
    /**
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $within  columns that split the records into groups with addresses of their own
     */
    public function make(string $model, string $name, string $fallback, ?int $exceptId = null, array $within = []): string
    {
        $base = Str::limit(Str::slug($name) ?: $fallback, 200, '');
        $slug = $base;

        for ($suffix = 2; $model::query()->where('slug', $slug)->where($within)->when($exceptId, fn ($query, int $id) => $query->whereKeyNot($id))->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
