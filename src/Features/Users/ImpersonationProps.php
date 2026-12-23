<?php

namespace Ssdev\Headless\Features\Users;

use Illuminate\Http\Request;

/**
 * What every page needs for the banner of an impersonation.
 */
final class ImpersonationProps
{
    public function __construct(private ImpersonationService $impersonation) {}

    /**
     * @return array{name: string, stopUrl: string}|null
     */
    public function for(Request $request): ?array
    {
        if ($request->user() === null || ! $request->hasSession() || ! $this->impersonation->isActive($request->session())) {
            return null;
        }

        return ['name' => (string) $request->user()->getAttribute('name'), 'stopUrl' => route('headless.impersonation.destroy')];
    }
}
