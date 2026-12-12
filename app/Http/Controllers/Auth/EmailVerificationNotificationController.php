<?php

namespace App\Http\Controllers\Auth;

use App\Actions\SendVerificationEmail;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification, at most one per cooldown.
     * Over the limit the user is sent back with a message instead of a 429.
     */
    public function store(Request $request, SendVerificationEmail $sendVerificationEmail): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(RouteServiceProvider::HOME);
        }

        $sendVerificationEmail->execute($user);

        return back()->with('status', 'verification-link-sent');
    }
}
