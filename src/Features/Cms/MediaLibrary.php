<?php

namespace Ssdev\Headless\Features\Cms;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Ssdev\Headless\Support\Images\ImageStore;

final class MediaLibrary extends ImageStore
{
    private const MAX_NAME = 200;

    protected function settings(): string
    {
        return 'headless.cms.media';
    }

    public function add(UploadedFile $file, ?string $alt): Media
    {
        return Media::query()->create([
            'name' => Str::limit($file->getClientOriginalName(), self::MAX_NAME, ''),
            'alt' => $alt,
            'path' => $this->store($file),
        ]);
    }

    public function remove(Media $media): void
    {
        $media->delete();
        $this->discard([$media->path]);
    }

    public function url(Media $media): string
    {
        return $this->urlOf($media->path);
    }
}
