<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReunionReactionRequest;
use App\Services\Reunions\ReunionReactions;
use App\Services\Reunions\ReunionWall;
use Illuminate\Http\JsonResponse;

class ReunionReactionController extends Controller
{
    public function toggle(ReunionReactionRequest $request, ReunionWall $wall, ReunionReactions $reactions, string $type, int $id): JsonResponse
    {
        $subject = $wall->resolve($type, $id);

        abort_if($subject->isHiddenFromReunionsWall(), 404);

        return response()->json($reactions->toggle($request->user(), $subject, $request->kind()));
    }
}
