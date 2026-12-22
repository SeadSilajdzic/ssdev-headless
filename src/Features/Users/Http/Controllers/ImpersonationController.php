<?php

namespace Ssdev\Headless\Features\Users\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Ssdev\Headless\Features\Users\ImpersonationService;
use Ssdev\Headless\Features\Users\ManagedUserRepository;
use Ssdev\Headless\Support\Flash;
use Symfony\Component\HttpFoundation\Response;

final class ImpersonationController
{
    public function __construct(private ImpersonationService $impersonation) {}

    public function store(Request $request, string $user, ManagedUserRepository $users): RedirectResponse
    {
        $this->impersonation->start($request->user(), $users->findOrFail($user), $request->session());

        return redirect()->route('headless.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $actor = $this->impersonation->actor($request->session());
        abort_if($actor === null, Response::HTTP_NOT_FOUND);

        $user = $request->user();
        $this->impersonation->stop($user, $actor, $request->session());

        return redirect()->route('headless.users.show', $user->getKey())->with(Flash::SUCCESS, __('headless::users.impersonation.stopped'));
    }
}
