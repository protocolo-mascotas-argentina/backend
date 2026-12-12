<?php

namespace App\Http\Controllers;

use App\Models\PetCredential;
use App\Services\Credential\CredentialIssuer;
use App\Utils\Enums\CredentialPlan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Renewing an IDM is free: the family confirms and the card gets another year.
 */
class CredentialRenewalController extends Controller
{
    public function show(string $petCredential, Request $request): View
    {
        $credential = $this->authorized($petCredential, $request);
        $startsAt = $credential->renewalStartsAt();

        return view('pets.credential.renew', [
            'credential' => $credential,
            'startsAt' => $startsAt,
            'endsAt' => $startsAt->copy()->addYears(CredentialPlan::Annual->years()),
        ]);
    }

    public function store(string $petCredential, Request $request, CredentialIssuer $issuer): RedirectResponse
    {
        $credential = $this->authorized($petCredential, $request);

        $issuer->renew($credential);

        return redirect()
            ->route('pet.credential', ['petCredential' => $credential->token])
            ->with('success', 'Listo, renovamos el IDM de '.$credential->pet_name.'.');
    }

    private function authorized(string $token, Request $request): PetCredential
    {
        $credential = PetCredential::query()->where('token', $token)->firstOrFail();

        abort_unless(
            $credential->isOwnedBy($request->user()) || $request->user()?->can('manage posts'),
            403
        );

        return $credential;
    }
}
