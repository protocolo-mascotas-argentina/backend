<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddMemberRequest;
use App\Http\Requests\UpdateMemberRoleRequest;
use App\Models\Gathering;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GatheringMembersController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
    }

    /**
     * Display a listing of members.
     */
    public function index(Gathering $gathering): View
    {
        $this->authorize('manageGathering', $gathering);

        $gathering->load(['users' => function ($query) {
            $query->orderByPivot('role', 'desc')->orderBy('name');
        }, 'creator']);

        return view('gatherings.members.index', compact('gathering'));
    }

    /**
     * Add a member to the gathering.
     */
    public function store(AddMemberRequest $request, Gathering $gathering): RedirectResponse
    {
        // Find user by email or username
        $user = User::where('email', $request->user_identifier)
            ->orWhere('username', $request->user_identifier)
            ->first();

        if (! $user) {
            return back()->withErrors(['user_identifier' => 'Usuario no encontrado.']);
        }

        // Check if already a member
        if ($gathering->isMember($user)) {
            return back()->withErrors(['user_identifier' => 'Este usuario ya es miembro de la agrupación.']);
        }

        // Add member
        $gathering->users()->attach($user->id, ['role' => $request->role]);

        // Log activity
        activity()
            ->performedOn($gathering)
            ->causedBy(auth()->user())
            ->withProperties(['added_user_id' => $user->id, 'role' => $request->role])
            ->log('agregó un miembro a la agrupación');

        return back()->with('success', 'Miembro agregado exitosamente.');
    }

    /**
     * Update member role.
     */
    public function updateRole(UpdateMemberRoleRequest $request, Gathering $gathering, User $user): RedirectResponse
    {
        if (! $gathering->isMember($user)) {
            return back()->withErrors(['error' => 'Este usuario no es miembro de la agrupación.']);
        }

        // Update role
        $gathering->users()->updateExistingPivot($user->id, ['role' => $request->role]);

        // Log activity
        activity()
            ->performedOn($gathering)
            ->causedBy(auth()->user())
            ->withProperties(['user_id' => $user->id, 'new_role' => $request->role])
            ->log('actualizó el rol de un miembro');

        return back()->with('success', 'Rol actualizado exitosamente.');
    }

    /**
     * Remove member from gathering.
     */
    public function destroy(Gathering $gathering, User $user): RedirectResponse
    {
        $this->authorize('manageGathering', $gathering);

        if (! $gathering->isMember($user)) {
            return back()->withErrors(['error' => 'Este usuario no es miembro de la agrupación.']);
        }

        // Prevent removing the creator if they're the only admin
        $adminCount = $gathering->admins()->count();
        $isAdmin = $gathering->isAdmin($user);

        if ($isAdmin && $adminCount <= 1) {
            return back()->withErrors(['error' => 'No se puede eliminar al único administrador de la agrupación.']);
        }

        // Remove member
        $gathering->users()->detach($user->id);

        // Log activity
        activity()
            ->performedOn($gathering)
            ->causedBy(auth()->user())
            ->withProperties(['removed_user_id' => $user->id])
            ->log('eliminó un miembro de la agrupación');

        return back()->with('success', 'Miembro eliminado exitosamente.');
    }
}
