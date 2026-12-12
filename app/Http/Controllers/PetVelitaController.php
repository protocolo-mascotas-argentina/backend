<?php

namespace App\Http\Controllers;

use App\Enums\VelitaVerdict;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Velitas\Velitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Lights a velita for a lost or found post. Every rule is in {@see Velitas};
 * this only turns the verdict into a redirect.
 */
class PetVelitaController extends Controller
{
    public function store(Request $request, Pet $pet, Velitas $velitas): RedirectResponse
    {
        $post = $pet->getCasePost();
        $user = $request->user();

        $verdict = $velitas->verdict($user, $post ?? $pet);

        abort_if(in_array($verdict, [VelitaVerdict::Disabled, VelitaVerdict::WrongKind], true), 404);
        abort_if($verdict === VelitaVerdict::NotFamily, 403);

        $back = redirect()->to(route('pet.profile', $pet).'#velitas');

        if ($verdict !== VelitaVerdict::Allowed || ! ($post instanceof LostPet || $post instanceof FoundPet)) {
            return $back->with('error', $verdict->message());
        }

        if ($velitas->light($user, $post) === null) {
            return $back->with('error', VelitaVerdict::CoolingDown->message());
        }

        $name = trim((string) $post->pet_name) ?: 'tu mascota';

        return $back
            ->with('success', "Encendiste una velita para que {$name} encuentre el camino a casa.")
            ->with('velita_lit', true);
    }
}
