<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRolesRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/**
 * The account detail screen where root reviews one user and decides which roles
 * that account carries. `root` itself is deliberately absent from the form: it
 * is only granted from the console (`app:assign-user-role`).
 */
class UserRolesController extends Controller
{
    /**
     * What each role means in plain Spanish, so whoever hands one out on this
     * screen knows what they are handing out.
     *
     * @var array<string, string>
     */
    private const ROLE_DESCRIPTIONS = [
        'root' => 'Control total del sistema. Sólo se asigna por consola.',
        'admin' => 'Administra la plataforma: publicaciones, usuarios, contenidos y configuración.',
        'moderator' => 'Modera publicaciones, coincidencias y contenido de la comunidad.',
        'support' => 'Atiende consultas: ve formularios, otorga cupos y gestiona pedidos.',
        'volunteer' => 'Colabora revisando formularios, fotos y publicaciones.',
        'pet-finder' => 'Persona que encuentra mascotas.',
        'pet-owner' => 'Persona que busca a su mascota.',
    ];

    public function show(Request $request, User $user): View
    {
        $user->loadCount([
            'formSubmissions',
            'lostPets',
            'foundPets',
            'seenPets',
            'lostPets as free_lost_posts_count',
        ]);

        return view('admin.users.show', [
            'user' => $user,
            'intake' => $user->intake,
            'assignableRoles' => $this->assignableRoleOptions(),
            'currentRoles' => $user->getRoleNames(),
            'isProtected' => $user->hasRole('root'),
        ]);
    }

    public function update(UpdateUserRolesRequest $request, User $user): RedirectResponse
    {
        if ($user->hasRole('root')) {
            return redirect()->back()->with('error', 'Los roles de un usuario root sólo se cambian por consola.');
        }

        $previousRoles = $user->getRoleNames()->all();
        $requestedRoles = array_values(array_intersect(
            $request->roleNames(),
            $this->assignableRoles()
        ));

        $user->syncRoles($requestedRoles);
        $user->load('roles');

        $granted = array_values(array_diff($requestedRoles, $previousRoles));
        $revoked = array_values(array_diff($previousRoles, $requestedRoles));

        if ($granted === [] && $revoked === []) {
            return redirect()
                ->route('admin.users.show', $user)
                ->with('success', "No hubo cambios en los roles de {$user->name}.");
        }

        activity()
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties([
                'type' => 'info',
                'target_user' => $user->id,
                'previous_roles' => $previousRoles,
                'current_roles' => $requestedRoles,
                'granted_roles' => $granted,
                'revoked_roles' => $revoked,
            ])
            ->log('Roles de usuario actualizados');

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', "Los roles de {$user->name} se actualizaron correctamente.");
    }

    /**
     * @return array<int, string>
     */
    private function assignableRoles(): array
    {
        return Role::query()
            ->where('name', '!=', 'root')
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    /**
     * @return array<int, array{name: string, description: string}>
     */
    private function assignableRoleOptions(): array
    {
        return array_map(fn (string $name): array => [
            'name' => $name,
            'description' => self::ROLE_DESCRIPTIONS[$name] ?? 'Rol personalizado.',
        ], $this->assignableRoles());
    }
}
