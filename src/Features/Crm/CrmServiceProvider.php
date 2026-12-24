<?php

namespace Ssdev\Headless\Features\Crm;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Ssdev\Headless\Features\Booking\Events\AppointmentBooked;
use Ssdev\Headless\Features\Crm\Listeners\AddCustomerToContacts;
use Ssdev\Headless\Features\Crm\Listeners\DeleteTenantCrm;
use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureRegistry;
use Ssdev\Headless\Features\Shop\Events\OrderPlaced;
use Ssdev\Headless\Features\Tenancy\Events\TenantDeleting;
use Ssdev\Headless\Features\Tenancy\TenantModels;
use Ssdev\Headless\Navigation\NavigationGroup;
use Ssdev\Headless\Navigation\NavigationItem;
use Ssdev\Headless\Navigation\NavigationRegistry;
use Ssdev\Headless\Routing\PackageRoutes;

final class CrmServiceProvider extends ServiceProvider
{
    private const TENANT_MODELS = [Company::class, Contact::class, Stage::class, Deal::class, Activity::class];

    public function boot(Dispatcher $events, FeatureRegistry $features, NavigationRegistry $navigation): void
    {
        Relation::morphMap(ActivitySubject::morphMap());

        if ($features->isEnabled(Feature::Tenancy->value)) {
            foreach (self::TENANT_MODELS as $model) {
                TenantModels::scope($model);
            }

            $events->listen(TenantDeleting::class, DeleteTenantCrm::class);
        }

        if (config('headless.crm.contacts_from_customers')) {
            $events->listen(AppointmentBooked::class, [AddCustomerToContacts::class, 'booked']);
            $events->listen(OrderPlaced::class, [AddCustomerToContacts::class, 'ordered']);
        }

        PackageRoutes::web(__DIR__.'/../../../routes/crm.php');
        PackageRoutes::api(__DIR__.'/../../../routes/crm-api.php');

        $this->addNavigation($navigation);
    }

    private function addNavigation(NavigationRegistry $navigation): void
    {
        $items = [
            'deals' => ['headless.crm.deals.board', 'kanban', CrmPermission::View],
            'contacts' => ['headless.crm.contacts.index', 'contact', CrmPermission::View],
            'companies' => ['headless.crm.companies.index', 'briefcase', CrmPermission::View],
            'tasks' => ['headless.crm.tasks.index', 'list-todo', CrmPermission::View],
            'stages' => ['headless.crm.stages.index', 'sliders', CrmPermission::Settings],
        ];

        foreach ($items as $key => [$route, $icon, $permission]) {
            $navigation->add(new NavigationItem("crm-{$key}", "headless::crm.navigation.{$key}", $route, $icon, NavigationGroup::Crm, permission: $permission->value, section: "headless.crm.{$key}"));
        }
    }
}
