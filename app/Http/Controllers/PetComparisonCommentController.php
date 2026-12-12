<?php

namespace App\Http\Controllers;

use App\Events\NewComparisonCommentCreated;
use App\Http\Requests\StorePetComparisonCommentRequest;
use App\Models\PetComparison;
use Illuminate\Http\JsonResponse;

class PetComparisonCommentController extends Controller
{
    /**
     * A voter can only say "se parecen" or "no se parecen". A comment is where
     * the reason lands: the collar, the scar, the block where it was seen. The
     * team reads it before opening the case with both families.
     */
    public function store(PetComparison $petComparison, StorePetComparisonCommentRequest $request): JsonResponse
    {
        $user = auth()->user();

        $comment = $petComparison->commentBy($user, $request->validated()['comment']);

        activity('comments')
            ->causedBy($user)
            ->performedOn($petComparison)
            ->withProperties([
                'type' => 'info',
                'comment_id' => $comment->id,
            ])
            ->log('comentó una comparativa');

        $comment->load('commentator');

        NewComparisonCommentCreated::dispatch($comment, $petComparison);

        return response()->json([
            'success' => true,
            'comment' => [
                'id' => $comment->id,
                'comment' => $comment->comment,
                'user_id' => $comment->user_id,
                'created_at' => $comment->created_at->diffForHumans(),
                'created_at_iso' => $comment->created_at->toIso8601String(),
                'edited_at' => null,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar_url' => method_exists($user, 'getAvatarUrl') ? $user->getAvatarUrl() : null,
                ],
            ],
        ]);
    }
}
