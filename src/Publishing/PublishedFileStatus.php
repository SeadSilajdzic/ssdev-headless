<?php

namespace Ssdev\Headless\Publishing;

enum PublishedFileStatus: string
{
    case Current = 'current';
    case Outdated = 'package changed';
    // Published before the package kept records, so it may or may not miss a change.
    case Unrecorded = 'unknown';
    case Removed = 'removed from package';

    public function needsReview(): bool
    {
        return $this !== self::Current;
    }
}
