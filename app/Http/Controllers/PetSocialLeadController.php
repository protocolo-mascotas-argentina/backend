<?php

namespace App\Http\Controllers;

use App\Enums\PetPostAbility;
use App\Enums\SocialLeadVerdict;
use App\Models\Pet;
use App\Models\SocialLead;
use App\Services\SocialLeads\SocialLeads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The family answers a "vale la pena revisar" post on their case ("ya la
 * revisé", "no es", or undo), and staff hide or show it again. Every rule is
 * in {@see SocialLeads}.
 */
class PetSocialLeadController extends Controller
{
    public function answer(Request $request, Pet $pet, SocialLead $socialLead, SocialLeads $leads): RedirectResponse
    {
        abort_unless($socialLead->pet_id === $pet->getKey(), 404);
        $post = $pet->lostPet ?? $pet->foundPet;
        abort_unless($post !== null && $request->user()->can(PetPostAbility::Manage, $post), 403);

        $validated = $request->validate([
            'verdict' => ['nullable', Rule::enum(SocialLeadVerdict::class)],
        ]);
        $verdict = SocialLeadVerdict::tryFrom((string) ($validated['verdict'] ?? ''));

        $leads->answer($socialLead, $request->user(), $verdict);

        return redirect()->to(route('pet.profile', $pet).'#vale-la-pena')
            ->with('success', match ($verdict) {
                SocialLeadVerdict::Checked => 'Listo, la marcaste como revisada.',
                SocialLeadVerdict::NotIt => 'Listo, la marcaste como que no es tu caso.',
                null => 'La volviste a poner para revisar.',
            });
    }

    public function hide(Request $request, Pet $pet, SocialLead $socialLead, SocialLeads $leads): RedirectResponse
    {
        abort_unless($socialLead->pet_id === $pet->getKey(), 404);
        abort_unless($leads->canHide($request->user()), 403);

        $hidden = $request->boolean('hidden', true);
        $leads->hide($socialLead, $request->user(), $hidden);

        return redirect()->to(route('pet.profile', $pet).'#vale-la-pena')
            ->with('success', $hidden ? 'Ocultaste la publicación para la familia.' : 'La familia vuelve a ver la publicación.');
    }
}
