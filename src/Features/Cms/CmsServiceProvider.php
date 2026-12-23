<?php

namespace Ssdev\Headless\Features\Cms;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Ssdev\Headless\Features\Cms\Listeners\DeleteTenantCms;
use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureRegistry;
use Ssdev\Headless\Features\Tenancy\Events\TenantDeleting;
use Ssdev\Headless\Features\Tenancy\TenantModels;
use Ssdev\Headless\Navigation\NavigationGroup;
use Ssdev\Headless\Navigation\NavigationItem;
use Ssdev\Headless\Navigation\NavigationRegistry;
use Ssdev\Headless\Routing\PackageRoutes;

final class CmsServiceProvider extends ServiceProvider
{
    private const TENANT_MODELS = [Media::class, Entry::class, Revision::class];

    private const NAVIGATION = ['pages' => 'file-text', 'posts' => 'newspaper', 'media' => 'image'];

    public function boot(Dispatcher $events, FeatureRegistry $features, NavigationRegistry $navigation): void
    {
        if ($features->isEnabled(Feature::Tenancy->value)) {
            foreach (self::TENANT_MODELS as $model) {
                TenantModels::scope($model);
            }

            $events->listen(TenantDeleting::class, DeleteTenantCms::class);
        }

        PackageRoutes::web(__DIR__.'/../../../routes/cms.php');
        PackageRoutes::api(__DIR__.'/../../../routes/cms-api.php');

        if (config('headless.cms.public')) {
            PackageRoutes::web(__DIR__.'/../../../routes/cms-public.php');
            PackageRoutes::api(__DIR__.'/../../../routes/cms-public-api.php');
        }

        foreach (self::NAVIGATION as $key => $icon) {
            $navigation->add(new NavigationItem("cms-{$key}", "headless::cms.navigation.{$key}", "headless.cms.{$key}.index", $icon, NavigationGroup::Cms, permission: CmsPermission::View->value, section: "headless.cms.{$key}"));
        }
    }
}
