<?php

namespace Ssdev\Headless\Features\Cms\Listeners;

use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\Media;
use Ssdev\Headless\Features\Cms\Revision;
use Ssdev\Headless\Features\Tenancy\Events\TenantDeleting;

/**
 * Runs inside the tenant being deleted, so the tenant scope finds only its records. The files go with the tenant's directory.
 */
final class DeleteTenantCms
{
    public function handle(TenantDeleting $event): void
    {
        foreach ([Revision::class, Entry::class, Media::class] as $model) {
            $model::query()->delete();
        }
    }
}
