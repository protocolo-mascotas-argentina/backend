<?php

namespace App\Http\Controllers\Auth;

use App\Actions\ChangeAccountEmail;
use App\Actions\SendVerificationEmail;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUnverifiedEmailRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;

class ChangeUnverifiedEmailController extends Controller
{
    /**
     * Fix a mistyped address from the verify-email page and mail the link to
     * the new one. Submitting the address already on file is a plain resend.
     */
    public function __invoke(
        UpdateUnverifiedEmailRequest $request,
        ChangeAccountEmail $changeAccountEmail,
        SendVerificationEmail $sendVerificationEmail,
    ): RedirectResponse {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(RouteServiceProvider::HOME);
        }

        $email = $request->validated('email');

        if ($email === $user->email) {
            $sendVerificationEmail->execute($user);
        } else {
            $changeAccountEmail->execute($user, $email);
        }

        return redirect()->route('verification.notice')->with('status', 'verification-link-sent');
    }
}
