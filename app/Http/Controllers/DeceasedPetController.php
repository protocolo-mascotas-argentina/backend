<?php

namespace App\Http\Controllers;

use App\Contracts\Heartbeatable;
use App\Enums\PetPostAbility;
use App\Events\PetDeceased;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeceasedPetController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        //
    }

    /**
     * Show memorial page for a deceased pet.
     */
    public function memorial(Pet $pet): View
    {
        $pet->load(['lostPet.location', 'foundPet.location', 'seenPet.location']);

        $post = $pet->getPostModel();

        if (! $post || $post->status !== PostStatus::DECEASED->value) {
            abort(404, 'Esta mascota no ha cruzado el arcoíris.');
        }

        // Determine post type and dates
        $postType = match (true) {
            $post instanceof LostPet => 'lost',
            $post instanceof FoundPet => 'found',
            $post instanceof SeenPet => 'seen',
            default => null,
        };

        $petName = $pet->name ?? 'Mascota';

        $this->seoManager->apply(
            "{$petName} - En memoria | Misión Mascota",
            null,
            "En memoria de {$petName} que cruzó el arcoíris. MMN {$pet->id}"
        );

        // Log memorial page view
        if (auth()->check()) {
            activity()
                ->causedBy(auth()->user())
                ->performedOn($pet)
                ->withProperties(['type' => 'memorial_view'])
                ->log('visitó la página memorial');
        }

        return view('pets.memorial', [
            'pet' => $pet,
            'post' => $post,
            'postType' => $postType,
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function execute(Pet $pet, Request $request)
    {
        $nin = $request->get('deceased_nin');
        $email = $request->get('deceased_email');
        $body = $request->get('deceased_body');
        $internal = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        $user = auth()->user();

        $post = $pet->getPostModel();

        if (! ($post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet)) {
            return response()->json(['status' => 'error', 'msg' => 'Publicación no modificable'], 400);
        }

        if (! $user->can('edit pet') && ! $user->can(PetPostAbility::Manage, $post)) {
            return response()->json(['status' => 'error', 'msg' => 'No podés modificar esta publicación'], 403);
        }

        if (empty($body)) {
            return response()->json(['status' => 'error', 'msg' => 'Debés indicar motivos de fallecimiento e información de contexto.'], 400);
        }

        if ($post->status === PostStatus::DECEASED->value) {
            return response()->json(['status' => 'error', 'msg' => 'Sin cambios'], 400);
        }

        $post->status = PostStatus::DECEASED->value;
        $post->petable->commentAsUser($user, $body);

        if ($post instanceof Heartbeatable) {
            $post->registerHeartbeat();
        }

        $post->save();

        event(new PetDeceased($user, $pet, $post));

        activity()
            ->causedBy(auth()->user())
            ->performedOn($post->petable)
            ->withProperties(['type' => 'info'])
            ->log('informó fallecimiento de mascota');

        logger()->info("User updated deceased pet POST {$post}");

        return response()->json();
    }
}
