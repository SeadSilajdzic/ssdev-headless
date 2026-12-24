<?php

namespace Ssdev\Headless\Setup;

use Illuminate\Contracts\Config\Repository;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Features\FeatureRegistry;
use Ssdev\Headless\Features\ModuleGroup;
use Ssdev\Headless\Installation\ProjectFiles;

final class SetupPage
{
    private const CONFIG_PATH = 'config/headless.php';

    public function __construct(
        private FeatureRegistry $features,
        private ReplaceableFiles $replaceableFiles,
        private ProjectFiles $files,
        private SetupProgress $progress,
        private SetupAccess $access,
        private Repository $config,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return [
            'groups' => array_map(fn (ModuleGroup $group) => ['key' => $group->value, 'label' => $group->label()], ModuleGroup::cases()),
            'modules' => array_map($this->module(...), $this->features->available()),
            'phases' => array_map(fn (SetupPhase $phase) => ['key' => $phase->value, 'label' => $phase->label()], SetupPhase::cases()),
            'coreInstalled' => $this->files->exists(self::CONFIG_PATH),
            'replaceableFiles' => $this->replaceableFiles->all(),
            'progress' => $this->progress(),
            'appUrl' => (string) $this->config->get('app.url'),
            'centralDomain' => (string) $this->config->get('headless.tenancy.central_domain'),
            'tokenHeader' => SetupAccess::TOKEN_HEADER,
            'token' => $this->access->token(),
            'urls' => [
                'store' => route('headless.setup.store', absolute: false),
                'progress' => route('headless.setup.progress', absolute: false),
                'app' => route('headless.dashboard', absolute: false),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function progress(): array
    {
        $current = $this->progress->current();
        unset($current['reserved_at']);

        return [...$current, 'log' => $this->progress->log()];
    }

    /**
     * @return array<string, mixed>
     */
    private function module(FeatureModule $module): array
    {
        return [
            'key' => $module->key(),
            'label' => $module->label(),
            'description' => $module->description(),
            'group' => $module->group()->value,
            'companions' => (object) $module->companions(),
            'packages' => array_keys($module->composerPackages()),
            'installed' => $this->features->isEnabled($module->key()),
        ];
    }
}
