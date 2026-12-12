<?php

namespace App\Http\Controllers\Admin;

use App\Events\NewCommentCreated;
use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;

class CommentPetController extends Controller
{
    /**
     * @return \Illuminate\Http\JsonResponse
     */
    public function execute(Pet $pet, Request $request)
    {
        if (! auth()->check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $commentText = $request->get('comment');

        $user = auth()->user();

        $comment = $pet->commentAsUser($user, $commentText);

        activity('comments')
            ->causedBy($user)
            ->performedOn($pet)
            ->withProperties([
                'type' => 'info',
                'comment_id' => $comment->id,
            ])
            ->log('comentó en el aviso');

        // Reload comment with relationships
        $comment->load('commentator');

        // Dispatch event for Telegram notification
        NewCommentCreated::dispatch($comment, $pet);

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
