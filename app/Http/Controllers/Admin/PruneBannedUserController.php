<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PruneBannedUserRequest;
use App\Models\User;
use App\Services\AccountDeletion\PruneBannedUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Deletes a banned account for good, after showing what goes with it.
 */
class PruneBannedUserController extends Controller
{
    public function __construct(private PruneBannedUser $pruneBannedUser) {}

    public function show(Request $request, User $user): View|RedirectResponse
    {
        if ($redirect = $this->refuse($request, $user)) {
            return $redirect;
        }

        return view('admin.users.prune', [
            'user' => $user->load('intake'),
            'preview' => $this->pruneBannedUser->preview($user),
        ]);
    }

    public function destroy(PruneBannedUserRequest $request, User $user): RedirectResponse
    {
        if ($redirect = $this->refuse($request, $user)) {
            return $redirect;
        }

        $summary = $this->pruneBannedUser->execute($user, $request->user());

        return redirect()->route('admin.users.index')
            ->with('success', "La cuenta #{$summary['user_id']} ({$summary['email']}) fue eliminada. Sus datos quedaron en la lista de bloqueo.");
    }

    private function refuse(Request $request, User $user): ?RedirectResponse
    {
        $error = match (true) {
            $request->user()->is($user) => 'No podés eliminar tu propia cuenta desde acá.',
            $user->hasRole('root') => 'No podés eliminar a un usuario root.',
            ! $user->isBanned() => 'Solo se pueden eliminar cuentas bloqueadas. Bloqueala primero.',
            default => null,
        };

        return $error === null ? null : redirect()->route('admin.users.index')->with('error', $error);
    }
}
