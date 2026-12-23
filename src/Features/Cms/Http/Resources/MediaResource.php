<?php

namespace Ssdev\Headless\Features\Cms\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Cms\Media;
use Ssdev\Headless\Features\Cms\MediaLibrary;

/**
 * @property Media $resource
 */
final class MediaResource extends JsonResource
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
     * @return ?array<string, mixed>
     */
    public static function inline(?Media $media): ?array
    {
        return $media === null ? null : ['id' => $media->id, 'name' => $media->name, 'alt' => $media->alt, 'url' => app(MediaLibrary::class)->url($media)];
    }
}
