<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePetSeoRequest;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

/**
 * Lets a moderator correct the SEO copy of a post by hand when the generated
 * text states something the case data does not support.
 */
class EditPetSeoController extends Controller
{
    public function update(Pet $pet, UpdatePetSeoRequest $request): JsonResponse
    {
        $post = $pet->getPostModel();

        if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
            return response()->json([
                'status' => 'error',
                'msg' => 'Esta mascota no tiene una publicación válida para editar el SEO.',
            ], 422);
        }

        $admin = $request->user();

        $title = trim((string) $request->input('seo_title'));
        $description = trim((string) $request->input('seo_description'));
        $body = trim((string) $request->input('seo_body'));

        $post->seo_title = $title !== '' ? $title : null;
        $post->seo_description = $description !== '' ? $description : null;
        $post->seo_body = $body !== '' ? $body : null;
        $post->seo_edited_at = now();

        if ($post->seo_generated_at === null) {
            $post->seo_generated_at = now();
        }

        $post->save();

        activity()
            ->causedBy($admin)
            ->performedOn($pet)
            ->withProperties(['type' => 'info', 'edited' => true])
            ->log('Editó manualmente la descripción SEO del aviso');

        Log::info("Admin #{$admin->id} manually edited SEO for pet #{$pet->id}");

        return response()->json([
            'status' => 'success',
            'msg' => 'Descripción SEO actualizada correctamente.',
        ]);
    }
}
