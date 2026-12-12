<?php

namespace App\Http\Controllers;

use App\Contracts\Heartbeatable;
use App\Enums\PetPostAbility;
use App\Events\PostDesisted;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\PostStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesistedPostController extends Controller
{
    /**
     * @return JsonResponse
     */
    public function execute(Pet $pet, Request $request)
    {
        $nin = $request->get('desisted_nin');
        $email = $request->get('desisted_email');
        $body = $request->get('desisted_body');
        $internal = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        $user = auth()->user();

        $post = $pet->getPostModel();

        if (! ($post instanceof LostPet || $post instanceof FoundPet)) {
            return response()->json(['status' => 'error', 'msg' => 'Publicación no modificable'], 400);
        }

        if (! $user->can('edit pet') && ! $user->can(PetPostAbility::Manage, $post)) {
            return response()->json(['status' => 'error', 'msg' => 'No podés modificar esta publicación'], 403);
        }

        if (empty($body)) {
            return response()->json(['status' => 'error', 'msg' => 'Debés indicar motivos y contexto.'], 400);
        }

        if ($post->status === PostStatus::DESISTED->value) {
            return response()->json(['status' => 'error', 'msg' => 'Sin cambios'], 400);
        }

        $post->status = PostStatus::DESISTED->value;
        $post->petable->commentAsUser($user, $body);

        if ($post instanceof Heartbeatable) {
            $post->registerHeartbeat();
        }

        $post->save();

        event(new PostDesisted($user, $pet, $post));

        activity()
            ->causedBy(auth()->user())
            ->performedOn($post->petable)
            ->withProperties(['type' => 'info'])
            ->log($post instanceof FoundPet ? 'dio de baja la publicación' : 'desisitió de la búsqueda');

        logger()->info("User updated desisted pet POST {$post}");

        return response()->json();
    }
}
