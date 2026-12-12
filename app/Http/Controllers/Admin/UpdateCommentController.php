<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use BeyondCode\Comments\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UpdateCommentController extends Controller
{
    /**
     * Update a comment.
     */
    public function execute(Comment $comment, Request $request): JsonResponse
    {
        if (! auth()->check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Check authorization
        if (! Gate::allows('update', $comment)) {
            return response()->json([
                'error' => 'No tienes permiso para editar este comentario o el tiempo límite ha expirado.',
            ], 403);
        }

        $validated = $request->validate([
            'comment' => 'required|string|max:5000',
        ]);

        $user = auth()->user();

        // Store original comment if first edit
        if (is_null($comment->original_comment)) {
            $comment->original_comment = $comment->comment;
        }

        $comment->comment = $validated['comment'];
        $comment->edited_at = now();
        $comment->edit_count = $comment->edit_count + 1;
        $comment->save();

        // Activity log
        activity('comments')
            ->causedBy($user)
            ->performedOn($comment->commentable)
            ->withProperties([
                'type' => 'info',
                'comment_id' => $comment->id,
                'edit_count' => $comment->edit_count,
            ])
            ->log('editó un comentario en el aviso');

        return response()->json([
            'success' => true,
            'comment' => [
                'id' => $comment->id,
                'comment' => $comment->comment,
                'edited_at' => $comment->edited_at->diffForHumans(),
                'edit_count' => $comment->edit_count,
            ],
        ]);
    }
}
