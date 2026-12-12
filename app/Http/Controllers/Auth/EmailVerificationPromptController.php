<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeEmail;
use App\Providers\RouteServiceProvider;
use App\Services\Mail\WebmailInbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt, with what the user needs to find
     * the email: where it went, who sends it and its subject, all read from
     * the same config and Mailable that send it so the page never drifts.
     */
    public function __invoke(Request $request, WebmailInbox $webmailInbox): RedirectResponse|View
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(RouteServiceProvider::HOME);
        }

        $fromAddress = (string) config('mail.from.address');

        return view('auth.verify-email', [
            'email' => $user->email,
            'fromName' => (string) config('mail.from.name'),
            'fromAddress' => $fromAddress,
            'subject' => (new WelcomeEmail($user))->envelope()->subject,
            'webmail' => $webmailInbox->for($user->email, 'in:anywhere from:'.$fromAddress),
        ]);
    }
}
