<?php

namespace App\Http\Controllers\MobileApp;

use App\Http\Controllers\Controller;
use App\Models\AppCaseSubmission;
use App\Services\MobileApp\AppCaseSubmissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * The link in the code e-mail: publishes the phone case like the code does
 * and logs the family in on the site, landing on the post's "listo" page.
 */
class AppCaseLinkController extends Controller
{
    public function __invoke(Request $request, AppCaseSubmission $submission, AppCaseSubmissions $submissions): RedirectResponse
    {
        try {
            $user = $submissions->verifyLink($submission, $request);
        } catch (ValidationException $e) {
            return redirect()->route('home')->with('error', (string) collect($e->errors())->flatten()->first());
        }

        if ($user !== null && $request->user() === null) {
            Auth::login($user, remember: true);
            $request->session()->regenerate();
        }

        $eventId = $submission->refresh()->formSubmission?->event_id;

        return $eventId !== null
            ? redirect()->route('submissions.complete', ['token' => $eventId])
            : redirect()->route('home');
    }
}
