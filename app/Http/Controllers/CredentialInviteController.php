<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\PetCredential;
use App\Services\Credential\CredentialClaimService;
use App\Utils\Enums\Species;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Lands the family that followed the post-reunion invitation. Guests reach it
 * after signing in, which is the moment an ownerless post finds its account.
 */
class CredentialInviteController extends Controller
{
    public function accept(Pet $pet, Request $request, CredentialClaimService $claims): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('login')->with('info', 'Iniciá sesión o creá tu cuenta para emitir el IDM.');
        }

        $credential = $pet->credential;

        if ($credential instanceof PetCredential) {
            return redirect()->to($credential->publicUrl())
                ->with('info', 'Esta mascota ya tiene su IDM.');
        }

        $claims->bindOwnership($pet, $user);

        if (! $claims->canClaim($pet, $user)) {
            return redirect()->route('credential.landing')
                ->with('error', 'No pudimos vincular esta mascota a tu cuenta. Escribinos y lo resolvemos.');
        }

        return redirect()->route(
            $pet->species === Species::CAT->value ? 'credential-cats.create' : 'credential-dogs.create',
            ['pet' => $pet->id]
        );
    }
}
