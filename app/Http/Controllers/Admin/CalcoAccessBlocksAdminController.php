<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BlockCalcoUserRequest;
use App\Models\User;
use App\Services\Calcos\CalcoAccessReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Keeping an account away from the calco print files, and letting it back.
 */
class CalcoAccessBlocksAdminController extends Controller
{
    public function store(BlockCalcoUserRequest $request, User $user, CalcoAccessReview $review): RedirectResponse
    {
        $review->block($user, $request->user(), $request->validated('reason'));

        return back()->with('success', "{$user->name} ya no puede pedir ni descargar los archivos de calcos.");
    }

    public function destroy(Request $request, User $user, CalcoAccessReview $review): RedirectResponse
    {
        $review->unblock($user, $request->user());

        return back()->with('success', "{$user->name} puede volver a pedir los archivos de calcos.");
    }
}
