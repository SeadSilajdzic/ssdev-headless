<?php

namespace Ssdev\Headless\Features\Cms\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Support\Records\ReferenceResource;

/**
 * @property Entry $resource
 */
final class EntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'title' => $this->resource->title,
            'slug' => $this->resource->slug,
            'status' => $this->resource->status()->value,
            'published_at' => $this->resource->published_at?->toIso8601String(),
            'menu_position' => $this->resource->menu_position,
            'excerpt' => $this->resource->excerpt,
            'body' => $this->resource->body,
            'cover' => MediaResource::inline($this->resource->cover),
            'author' => ReferenceResource::inline($this->resource->author),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
