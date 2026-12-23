<?php

namespace Ssdev\Headless\Features\Crm\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Crm\Deal;
use Ssdev\Headless\Support\Records\ReferenceResource;

/**
 * @property Deal $resource
 */
final class DealResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'title' => $this->resource->title,
            'amount' => $this->resource->amount,
            'currency' => config('headless.crm.currency'),
            'stage' => StageResource::make($this->resource->stage)->resolve($request),
            'contact' => ReferenceResource::inline($this->resource->contact),
            'company' => ReferenceResource::inline($this->resource->company),
            'owner' => ReferenceResource::inline($this->resource->owner),
            'expected_close_on' => $this->resource->expected_close_on?->toDateString(),
            'closed_at' => $this->resource->closed_at?->toIso8601String(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
