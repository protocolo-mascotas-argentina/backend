<?php

namespace App\Http\Controllers;

use App\Events\FoundPetCareFlagChanged;
use App\Http\Requests\UpdateFoundPetCareFlagRequest;
use App\Models\Pet;
use App\Utils\Enums\PostStatus;
use Illuminate\Http\JsonResponse;

/**
 * Raises or lowers the care needs a pet in tránsito carries: offered for
 * adoption, or looking for a new foster home. The post keeps its own status,
 * so the family can still find it.
 */
class FoundPetCareFlagController extends Controller
{
    public function update(Pet $pet, UpdateFoundPetCareFlagRequest $request): JsonResponse
    {
        $post = $request->foundPet();

        if (is_null($post)) {
            return response()->json(['status' => 'error', 'msg' => 'Esta publicación no es de una mascota en tránsito'], 400);
        }

        if ($post->status !== PostStatus::ACTIVE->value) {
            return response()->json(['status' => 'error', 'msg' => 'La publicación no está activa'], 400);
        }

        $flag = $request->careFlag();
        $raised = $request->boolean('raised');
        $reason = $request->input('reason');

        if ($post->hasCareFlag($flag) === $raised) {
            return response()->json(['status' => 'error', 'msg' => 'Sin cambios'], 400);
        }

        $post->setCareFlag($flag, $raised, $reason);

        $user = $request->user();

        activity()
            ->causedBy($user)
            ->performedOn($pet)
            ->withProperties(['type' => 'info', 'flag' => $flag->value, 'raised' => $raised])
            ->log($flag->activityDescription($raised));

        event(new FoundPetCareFlagChanged($user, $pet, $post, $flag, $raised, $raised ? $reason : null));

        logger()->info("User updated care flag {$flag->value} to ".($raised ? 'on' : 'off')." on POST {$post}");

        return response()->json([
            'status' => 'success',
            'msg' => $raised
                ? $flag->label().': pedido publicado.'
                : $flag->label().': pedido dado de baja.',
            'raised' => $raised,
        ]);
    }
}
