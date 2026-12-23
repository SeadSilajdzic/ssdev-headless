<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Turns names into the part of the address that is unique among the records of one kind.
 */
final class Slugs
{
    /**
     * @param  class-string<Model>  $model
     */
    public function unique(string $model, string $name, string $fallback, ?int $exceptId = null): string
    {
        $base = Str::limit(Str::slug($name) ?: $fallback, 200, '');
        $slug = $base;

        for ($suffix = 2; $model::query()->where('slug', $slug)->when($exceptId, fn ($query, int $id) => $query->whereKeyNot($id))->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
