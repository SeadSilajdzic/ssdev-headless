<?php

namespace Ssdev\Headless\Features\Cms\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Cms\Revision;
use Ssdev\Headless\Support\Records\ReferenceResource;

/**
 * @property Revision $resource
 */
final class RevisionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'title' => $this->resource->title,
            'replaced_by' => ReferenceResource::inline($this->resource->replacedBy),
            'replaced_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
