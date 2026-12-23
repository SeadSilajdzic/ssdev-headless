<?php

namespace Ssdev\Headless\Features\Cms\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\MediaLibrary;
use Ssdev\Headless\Features\Cms\TextRenderer;

/**
 * What visitors read; it leaves out who wrote it.
 *
 * @property Entry $resource
 */
final class PublicEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'title' => $this->resource->title,
            'slug' => $this->resource->slug,
            'excerpt' => $this->resource->excerpt,
            'cover' => $this->resource->cover === null ? null : ['url' => app(MediaLibrary::class)->url($this->resource->cover), 'alt' => $this->resource->cover->alt],
            'published_at' => $this->resource->published_at?->toIso8601String(),
            'html' => app(TextRenderer::class)->toHtml($this->resource->body),
        ];
    }
}
