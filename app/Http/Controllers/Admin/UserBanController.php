<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserBanRequest;
use App\Models\User;
use App\Services\Bans\BanList;
use App\Services\Family\PostFamily;
use Illuminate\Http\RedirectResponse;

class UserBanController extends Controller
{
    public function update(UpdateUserBanRequest $request, User $user, BanList $banList): RedirectResponse
    {
        $admin = $request->user();

        if ($admin->is($user)) {
            return redirect()->back()->with('error', 'No puedes bloquear tu propia cuenta.');
        }

        if ($user->hasRole('root')) {
            return redirect()->back()->with('error', 'No puedes bloquear a un usuario root.');
        }

        if ($request->boolean('is_banned')) {
            $user->forceFill([
                'banned_at' => now(),
                'ban_reason' => (string) $request->string('ban_reason')->trim(),
            ])->save();

            $banList->banUser($user, $user->ban_reason, $admin);
            app(PostFamily::class)->dropMemberships($user);

            activity()
                ->causedBy($admin)
                ->performedOn($user)
                ->withProperties([
                    'banned_at' => $user->banned_at,
                    'ban_reason' => $user->ban_reason,
                ])
                ->log('Usuario bloqueado');

            return redirect()->back()->with('success', "{$user->name} fue bloqueado correctamente.");
        }

        $user->forceFill([
            'banned_at' => null,
            'ban_reason' => null,
        ])->save();

        $banList->liftUser($user);

        activity()
            ->causedBy($admin)
            ->performedOn($user)
            ->log('Usuario desbloqueado');

        return redirect()->back()->with('success', "{$user->name} fue desbloqueado correctamente.");
    }
}
