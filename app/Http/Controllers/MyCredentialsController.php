<?php

namespace App\Http\Controllers;

use App\Models\PetCredential;
use App\Utils\Enums\CredentialStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The family's own pets, as documents: validity, exposure, printable card,
 * renewal and the one click that turns an IDM into a lost-pet report.
 *
 * Whatever needs the family's attention floats to the top, because that is the
 * only reason to open this page unprompted.
 */
class MyCredentialsController extends Controller
{
    public function index(Request $request): View
    {
        $credentials = $request->user()
            ->petCredentials()
            ->with(['petable', 'contact'])
            ->latest()
            ->get()
            ->sortBy(fn (PetCredential $credential): int => $this->urgency($credential))
            ->values();

        return view('pets.mine', [
            'credentials' => $credentials,
            'validCount' => $this->countOf($credentials, CredentialStatus::Active),
            'attentionCount' => $credentials
                ->filter(fn (PetCredential $credential): bool => $this->urgency($credential) < 2)
                ->count(),
        ]);
    }

    /**
     * Sort key: what is about to break comes first, what is settled comes last.
     */
    private function urgency(PetCredential $credential): int
    {
        return match ($credential->effectiveStatus()) {
            CredentialStatus::Grace => 0,
            CredentialStatus::Expired => 1,
            CredentialStatus::Active => 2,
            CredentialStatus::Revoked => 3,
        };
    }

    /**
     * @param  Collection<int, PetCredential>  $credentials
     */
    private function countOf(Collection $credentials, CredentialStatus $status): int
    {
        return $credentials
            ->filter(fn (PetCredential $credential): bool => $credential->effectiveStatus() === $status)
            ->count();
    }
}
