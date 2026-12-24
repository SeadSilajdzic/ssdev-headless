<?php

namespace Ssdev\Headless\Features;

use Illuminate\Support\ServiceProvider;
use Ssdev\Headless\Installation\InstallStep;
use Ssdev\Headless\Permissions\HeadlessPermission;

interface FeatureModule
{
    public function key(): string;

    public function label(): string;

    public function description(): string;

    public function group(): ModuleGroup;

    /**
     * Features the setup page selects along with this one. Every feature also works without them.
     *
     * @return array<string, string> feature key => why the two belong together
     */
    public function companions(): array;

    /**
     * @return array<string, string> package name => version constraint
     */
    public function composerPackages(): array;

    /**
     * @return class-string<ServiceProvider>
     */
    public function serviceProvider(): string;

    /**
     * @return list<class-string<InstallStep>>
     */
    public function installSteps(): array;

    /**
     * @return array<string, string> migration name without timestamp => source path
     */
    public function migrations(): array;

    /**
     * @return array<string, string> trait name => import statement the User model needs
     */
    public function userTraits(): array;

    /**
     * @return list<class-string<HeadlessPermission>>
     */
    public function permissions(): array;

    /**
     * File name of the application's contract test, e.g. HeadlessTwoFactorApiContractTest.php; its stub lives in stubs/install.
     */
    public function apiContractTest(): ?string;
}
