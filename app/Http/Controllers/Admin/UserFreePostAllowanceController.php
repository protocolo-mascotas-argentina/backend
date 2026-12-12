<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Posts\FreeLostPostPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A family that already spent its one free lost pet post and needs another one
 * asks support; support widens the allowance of that account by one.
 */
class UserFreePostAllowanceController extends Controller
{
    public function update(Request $request, User $user, FreeLostPostPolicy $policy): RedirectResponse
    {
        $this->authorize('grant waiver');

        $validated = $request->validate([
            'allowance' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        $user->forceFill(['free_lost_post_allowance' => $validated['allowance']])->save();

        activity()
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties([
                'type' => 'info',
                'free_lost_post_allowance' => $user->free_lost_post_allowance,
                'free_lost_posts_used' => $policy->used($user),
            ])
            ->log('Cupo de publicaciones de perdidos actualizado');

        return redirect()->back()->with(
            'success',
            "{$user->name} puede publicar {$user->free_lost_post_allowance} aviso(s) de perdido."
        );
    }
}
