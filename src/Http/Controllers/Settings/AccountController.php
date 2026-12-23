<?php

namespace Ssdev\Headless\Http\Controllers\Settings;

use Illuminate\Contracts\Auth\StatefulGuard;
use Inertia\Inertia;
use Ssdev\Headless\Account\AccountDeletionService;
use Ssdev\Headless\Http\Requests\Settings\DeleteAccountRequest;
use Symfony\Component\HttpFoundation\Response;

final class AccountController
{
    public function destroy(DeleteAccountRequest $request, AccountDeletionService $accounts, StatefulGuard $guard): Response
    {
        $user = $request->user();

        // First, as a feature may refuse the deletion, and then the user stays signed in to read why.
        $accounts->delete($user);
        // With a token left, logout() would save a new one and so insert the deleted user again.
        $user->setRememberToken(null);
        $guard->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // The application's home may not be an Inertia page, which a plain redirect would open in a modal.
        return Inertia::location(url('/'));
    }
}
