<?php

namespace App\Http\Controllers;

use App\Models\PetPostTombstone;
use App\Utils\Enums\Species;
use Illuminate\Http\Response;

/**
 * What a link to a pruned post answers: 410 Gone with a plain "archivado" page
 * (species, zone, month; no photo), so readers know and search engines drop it.
 */
class ArchivedPostController extends Controller
{
    public function forPet(mixed $petId): Response
    {
        $tombstone = is_numeric($petId)
            ? PetPostTombstone::query()->where('pet_id', (int) $petId)->latest('pruned_at')->first()
            : null;

        abort_if($tombstone === null, 404);

        $details = collect([
            mb_strtolower((string) Species::tryFrom((string) $tombstone->species)?->label()),
            collect([$tombstone->city, $tombstone->province])->filter()->unique()->implode(', '),
            ($tombstone->occurred_at ?? $tombstone->post_created_at)?->translatedFormat('F \d\e Y'),
        ])->filter()->implode(', ');

        return response()->view('pets.archived', [
            'tombstone' => $tombstone,
            'details' => $details !== '' ? $details : null,
        ], 410)->header('X-Robots-Tag', 'noindex');
    }
}
