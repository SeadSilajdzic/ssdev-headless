<?php

namespace Ssdev\Headless\Features\Crm\Http\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A related record or person, only by id and name.
 *
 * @property Model $resource
 */
final class ReferenceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return (array) self::inline($this->resource);
    }

    /**
     * For use inside another resource: Inertia would wrap a nested resource object in "data".
     *
     * @return ?array{id: mixed, name: mixed}
     */
    public static function inline(?Model $record): ?array
    {
        return $record === null ? null : ['id' => $record->getKey(), 'name' => $record->getAttribute('name')];
    }
}
