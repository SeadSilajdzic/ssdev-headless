<?php

namespace Ssdev\Headless\Features\Crm\Listeners;

use Ssdev\Headless\Features\Crm\Activity;
use Ssdev\Headless\Features\Crm\Company;
use Ssdev\Headless\Features\Crm\Contact;
use Ssdev\Headless\Features\Crm\Deal;
use Ssdev\Headless\Features\Crm\Stage;
use Ssdev\Headless\Features\Tenancy\Events\TenantDeleting;

/**
 * Runs inside the tenant being deleted, so the tenant scope finds only its records.
 */
final class DeleteTenantCrm
{
    public function handle(TenantDeleting $event): void
    {
        // Deals before stages, which refuse to go while a deal points at them.
        foreach ([Activity::class, Deal::class, Contact::class, Company::class, Stage::class] as $model) {
            $model::query()->delete();
        }
    }
}
