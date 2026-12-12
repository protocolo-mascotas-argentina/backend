<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GeneratePostSeoJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GeneratePetSeoController extends Controller
{
    /**
     * Synchronously (re)generate the search-engine-friendly copy for a post
     * and report whether the AI produced new content.
     */
    public function execute(Pet $pet, Request $request): JsonResponse
    {
        $this->authorize('generate post seo');

        $post = $pet->getPostModel();

        if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
            return response()->json([
                'status' => 'error',
                'msg' => 'Esta mascota no tiene una publicación válida para generar SEO.',
            ], 422);
        }

        if ($post->petable === null || $post->location === null) {
            return response()->json([
                'status' => 'error',
                'msg' => 'Faltan datos de la mascota o la ubicación para generar la descripción.',
            ], 422);
        }

        $admin = $request->user();

        try {
            GeneratePostSeoJob::dispatchSync($post, force: true, throwOnFailure: true);
        } catch (\Throwable $e) {
            activity()
                ->causedBy($admin)
                ->performedOn($pet)
                ->withProperties(['type' => 'error', 'generated' => false, 'reason' => $e->getMessage()])
                ->log('Falló la generación de descripción SEO del aviso');

            Log::warning("Admin #{$admin->id} SEO generation failed for pet #{$pet->id}: {$e->getMessage()}");

            return response()->json([
                'status' => 'error',
                'msg' => $e->getMessage(),
            ], 422);
        }

        $post->refresh();

        activity()
            ->causedBy($admin)
            ->performedOn($pet)
            ->withProperties(['type' => 'info', 'generated' => true])
            ->log('Generó descripción SEO del aviso');

        Log::info("Admin #{$admin->id} generated SEO for pet #{$pet->id}");

        return response()->json([
            'status' => 'success',
            'msg' => 'Descripción SEO generada correctamente.',
            'seo_title' => $post->seo_title,
        ]);
    }
}
