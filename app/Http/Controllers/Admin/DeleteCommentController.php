<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use BeyondCode\Comments\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class DeleteCommentController extends Controller
{
    /**
     * Delete a comment.
     */
    public function execute(Comment $comment): JsonResponse
    {
        if (! auth()->check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Check authorization
        if (! Gate::allows('delete', $comment)) {
            return response()->json([
                'error' => 'No tienes permiso para eliminar este comentario o el tiempo límite ha expirado.',
            ], 403);
        }

        $user = auth()->user();
        $commentableId = $comment->commentable_id;
        $commentableType = $comment->commentable_type;

        // Activity log before deletion
        activity('comments')
            ->causedBy($user)
            ->withProperties([
                'type' => 'warning',
                'comment_id' => $comment->id,
                'commentable_id' => $commentableId,
                'commentable_type' => $commentableType,
            ])
            ->log('eliminó un comentario');

        $comment->delete();

        return response()->json(['success' => true]);
    }
}
