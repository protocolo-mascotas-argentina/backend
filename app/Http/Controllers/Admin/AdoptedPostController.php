<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PetPostAbility;
use App\Events\PetAdopted;
use App\Http\Controllers\Controller;
use App\Models\FoundPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdoptedPostController extends Controller
{
    /**
     * @return JsonResponse
     */
    public function execute(Pet $pet, Request $request)
    {
        // $this->authorize('comment pet');
        $nin = $request->get('adoption_nin');
        $email = $request->get('adoption_email');
        $body = $request->get('adoption_body');
        $internal = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        $user = auth()->user();

        $post = $pet->getPostModel();

        if (! ($post instanceof FoundPet || $post instanceof SeenPet)) {
            return response()->json(['status' => 'error', 'msg' => 'Publicación no válida para adopción'], 400);
        }

        if (is_null($user)) {
            logger()->info('GUEST USER Renewal attempt');

            return response()->json(['status' => 'error', 'msg' => 'No autenticado. Debés iniciar la sesión para poder registrar la adopción. Ponete en contacto por instagram o whatsapp para si necesitás ayuda para registrarte.'], 403);
        }

        if (! $user->can('edit pet') && ! $user->can(PetPostAbility::Manage, $post)) {
            return response()->json(['status' => 'error', 'msg' => 'No es tu publicación'], 403);
        }

        if ($post->status === PostStatus::REUNITED->value) {
            return response()->json(['status' => 'error', 'msg' => 'No se puede adoptar mascota ya reencontrada'], 400);
        }

        if ($post->status === PostStatus::ADOPTED->value) {
            return response()->json(['status' => 'error', 'msg' => 'No se puede adoptar mascota ya adoptada'], 400);
        }

        $post->status = PostStatus::ADOPTED->value;
        $post->save();

        $post->petable->commentAsUser($user, 'ADOPCIÓN: '.$body);

        event(new PetAdopted($user, $pet, $post));

        activity()
            ->causedBy(auth()->user())
            ->performedOn($post->petable)
            ->withProperties(['type' => 'info'])
            ->log('informó mascota adoptada');

        logger()->info("User registered adopted pet POST {$post}");

        return response()->json();
    }
}
