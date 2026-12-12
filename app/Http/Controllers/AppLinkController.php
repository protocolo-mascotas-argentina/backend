<?php

namespace App\Http\Controllers;

use App\Models\AppStaffKey;
use App\Services\MobileApp\AppSightingTrust;
use App\Services\MobileApp\AppStaff;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Mi cuenta → App del teléfono: any account gets a short code to type into
 * the phone app, and sees and unlinks the phones linked to it. Linked, the
 * phone's sightings go out without the review window while the account
 * qualifies; staff also review sightings from the app.
 */
class AppLinkController extends Controller
{
    public function __construct(private AppStaff $links) {}

    public function show(Request $request, AppSightingTrust $trust): View
    {
        $this->guard();
        $user = $request->user();

        return view('app-link.show', [
            'phones' => $this->links->keysOf($user),
            'max' => AppStaff::MAX_KEYS,
            'isStaff' => $this->links->isStaff($user),
            'skipsReview' => $trust->qualifies($user),
            'whyNot' => $trust->whyNot($user),
            'hours' => $trust->windowHours(),
        ]);
    }

    public function store(Request $request): Response
    {
        $this->guard();

        return response()
            ->view('app-link.code', [
                'code' => $this->links->issueCode($request->user()),
                'minutes' => AppStaff::CODE_MINUTES,
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function destroy(Request $request, AppStaffKey $phone): RedirectResponse
    {
        abort_if($phone->user_id !== $request->user()->id, 404);

        $this->links->unlink($phone, $request->user());

        return redirect()->route('app-link.show')->with('status', 'Desvinculamos «'.$phone->name.'».');
    }

    private function guard(): void
    {
        abort_unless($this->links->enabled(), 404);
    }
}
