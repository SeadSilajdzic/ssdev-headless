<?php

namespace Ssdev\Headless\Features\Cms;

use Illuminate\Validation\ValidationException;

final class MediaService
{
    public function __construct(
        private EntryRepository $entries,
        private MediaLibrary $library,
    ) {}

    public function delete(Media $media): void
    {
        if ($this->entries->uses($media)) {
            throw ValidationException::withMessages(['media' => __('headless::cms.media.errors.in_use')]);
        }

        $this->library->remove($media);
    }
}
