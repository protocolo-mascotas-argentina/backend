<?php

namespace App\Http\Controllers;

use App\Enums\PetPostAbility;
use App\Events\PetSupportAdded;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PetSupportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['supporters']);
    }

    /**
     * Toggle support for a pet post.
     */
    public function toggle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'post_type' => 'required|in:lost,found,seen',
            'post_id' => 'required|integer',
            'message' => 'nullable|string|max:500',
        ]);

        $user = auth()->user();

        $supportable = $this->getSupportableModel(
            $validated['post_type'],
            $validated['post_id']
        );

        if (! $supportable) {
            return response()->json([
                'success' => false,
                'message' => 'Publicación no encontrada',
            ], 404);
        }

        $this->authorize(PetPostAbility::Support, $supportable);

        $isSupporting = $user->toggleSupport(
            $supportable,
            $validated['message'] ?? null
        );

        if ($isSupporting) {
            $supportable->increment('supports_count');
            $supportable->recordBump();

            PetSupportAdded::dispatch(
                $supportable,
                $user,
                (int) $supportable->fresh()->supports_count,
                $validated['message'] ?? null,
            );
        } else {
            $supportable->decrement('supports_count');
        }

        activity('pet-support')
            ->causedBy($user)
            ->performedOn($supportable)
            ->withProperties(['type' => 'info'])
            ->log($isSupporting ? 'dio apoyo solidario a publicación' : 'quitó apoyo solidario');

        return response()->json([
            'success' => true,
            'is_supporting' => $isSupporting,
            'supports_count' => $supportable->fresh()->supports_count,
        ]);
    }

    /**
     * Get supporters list for a pet post.
     */
    public function supporters(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'post_type' => 'required|in:lost,found,seen',
            'post_id' => 'required|integer',
        ]);

        $supportable = $this->getSupportableModel(
            $validated['post_type'],
            $validated['post_id']
        );

        if (! $supportable) {
            return response()->json([
                'success' => false,
                'message' => 'Publicación no encontrada',
            ], 404);
        }

        $supporters = $supportable->supporters()
            ->with('profile.media')
            ->limit(20)
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->username ?: 'Miembro de la comunidad',
                    'username' => $user->username,
                    'avatar_url' => $user->publicAvatarUrl(),
                    'message' => $user->pivot->message,
                    'supported_at' => $user->pivot->created_at->diffForHumans(),
                ];
            });

        return response()->json([
            'success' => true,
            'supporters' => $supporters,
            'total_count' => $supportable->supports_count,
        ]);
    }

    /**
     * Helper: Get supportable model by type and ID.
     */
    private function getSupportableModel(string $type, int $id)
    {
        return match ($type) {
            'lost' => LostPet::find($id),
            'found' => FoundPet::find($id),
            'seen' => SeenPet::find($id),
            default => null,
        };
    }
}
