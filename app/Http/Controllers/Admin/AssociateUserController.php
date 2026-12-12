<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssociateUserController extends Controller
{
    public function create()
    {
        $this->authorize('associate user');

        return view('admin.moderation.associate-user.index');
    }

    public function store(Request $request)
    {
        $this->authorize('associate user');

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'pet_id' => ['required', 'exists:pets,id'],
            'pet_name_check' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = User::where('email', $validated['email'])->first();

        $existingSubmission = FormSubmission::where('user_id', $user->id)->first();
        if ($existingSubmission) {
            return $this->errorResponse($request, [
                'email' => ['Este usuario ya tiene publicaciones asociadas.'],
            ]);
        }

        /** @var Pet $pet */
        $pet = Pet::findOrFail($validated['pet_id']);

        $enteredName = Str::of($validated['pet_name_check'])->lower()->explode(' ')->first();
        $actualName = Str::of($pet->name)->lower()->explode(' ')->first();

        if ($enteredName !== $actualName) {
            return $this->errorResponse($request, [
                'pet_name_check' => ['El nombre ingresado no coincide con el nombre registrado de la mascota.'],
            ]);
        }

        $post = $pet->getPostModel();

        if (! $post) {
            return $this->errorResponse($request, [
                'form' => ['No se encontró una publicación relacionada con esta mascota.'],
            ]);
        }

        if (! is_null($post->user_id) && $post->user_id !== $user->id) {
            return $this->errorResponse($request, [
                'form' => ['La publicación ya pertenece a otro usuario.'],
            ]);
        }

        if (! is_null($post->user_id) && $post->user_id === $user->id) {
            return $this->errorResponse($request, [
                'form' => ['La publicación ya está asignada a este usuario.'],
            ]);
        }

        $post->update(['user_id' => $user->id]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties([
                'type' => 'admin',
                'user_id' => $user->id,
            ])
            ->log('asoció usuario a publicación de mascota');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Formulario asociado correctamente.',
            ]);
        }

        return redirect()->back()->with('status', 'Formulario asociado correctamente.');
    }

    /**
     * Helper to return validation-style error responses.
     */
    private function errorResponse(Request $request, array $errors)
    {
        if ($request->expectsJson()) {
            throw ValidationException::withMessages($errors);
        }

        return back()->withErrors($errors);
    }
}
