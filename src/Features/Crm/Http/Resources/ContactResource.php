<?php

namespace Ssdev\Headless\Features\Crm\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Crm\Contact;
use Ssdev\Headless\Support\Records\ReferenceResource;

/**
 * @property Contact $resource
 */
final class ContactResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'email' => $this->resource->email,
            'phone' => $this->resource->phone,
            'job_title' => $this->resource->job_title,
            'company' => ReferenceResource::inline($this->resource->company),
            'owner' => ReferenceResource::inline($this->resource->owner),
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
