<?php

namespace App\Http\Controllers;

use App\Models\PetCredential;
use App\Utils\Enums\CredentialExposure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The exposure switch and the printed-number shortcut: free, instant, and never
 * touching the card's validity.
 */
class CredentialSettingsController extends Controller
{
    public function update(string $petCredential, Request $request): RedirectResponse
    {
        $credential = PetCredential::query()->where('token', $petCredential)->firstOrFail();

        abort_unless(
            $credential->isOwnedBy($request->user()) || $request->user()?->can('manage posts'),
            403
        );

        $validated = $request->validate([
            'exposure' => ['required', Rule::enum(CredentialExposure::class)],
            'direct_access' => ['nullable', 'boolean'],
        ]);

        $credential->update([
            'exposure' => CredentialExposure::from($validated['exposure']),
            'direct_access' => (bool) ($validated['direct_access'] ?? false),
        ]);

        activity()
            ->causedBy($request->user())
            ->performedOn($credential)
            ->withProperties(['type' => 'info', 'exposure' => $validated['exposure']])
            ->log('cambió la visibilidad de un IDM');

        return back()->with('success', 'Actualizamos la visibilidad de la ficha.');
    }
}
