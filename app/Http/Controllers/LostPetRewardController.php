<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLostPetRewardRequest;
use App\Models\Pet;
use App\Utils\Enums\PostStatus;
use Illuminate\Http\JsonResponse;

/**
 * Lets a family offer a reward once their post is live, never while first
 * reporting. Only "Hay Recompensa" is ever published: the amount and note stay
 * with the family and the team.
 */
class LostPetRewardController extends Controller
{
    public function update(Pet $pet, UpdateLostPetRewardRequest $request): JsonResponse
    {
        $post = $request->lostPet();

        if (is_null($post)) {
            return response()->json(['status' => 'error', 'msg' => 'Esta publicación no es de una mascota perdida'], 400);
        }

        if ($post->status !== PostStatus::ACTIVE->value) {
            return response()->json(['status' => 'error', 'msg' => 'La publicación no está activa'], 400);
        }

        $offersReward = $request->boolean('offers_reward');
        $note = trim((string) $request->input('reward_text', ''));

        $post->update([
            'reward_optin' => $offersReward,
            'reward_type' => null,
            'reward_amount' => $offersReward ? $request->integer('reward_amount') ?: null : null,
            'reward_text' => $offersReward && $note !== '' ? $note : null,
        ]);

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info', 'offers_reward' => $offersReward])
            ->log($offersReward ? 'Ofreció una recompensa' : 'Retiró la recompensa');

        logger()->info('User set reward to '.($offersReward ? 'on' : 'off')." on POST {$post}");

        return response()->json([
            'status' => 'success',
            'msg' => $offersReward
                ? 'Listo: la publicación muestra "Hay Recompensa".'
                : 'Listo: la recompensa ya no se muestra.',
            'offers_reward' => $offersReward,
        ]);
    }
}
