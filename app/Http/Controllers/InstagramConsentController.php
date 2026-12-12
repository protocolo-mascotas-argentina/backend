<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateInstagramConsentRequest;
use App\Models\Pet;
use Illuminate\Http\RedirectResponse;

/**
 * The family's say on our Instagram account: whether we may publish the case
 * (allowed by default) and whether we may name their own account (only when
 * they say so). Saying no after we published puts the post on the admin
 * page's removal list, since the API cannot delete it.
 */
class InstagramConsentController extends Controller
{
    public function update(Pet $pet, UpdateInstagramConsentRequest $request): RedirectResponse
    {
        $post = $request->casePost();
        $allowed = $request->boolean('allowed');
        $mention = $allowed && $request->boolean('mention');

        $post->update([
            'instagram_opted_out_at' => $allowed ? null : ($post->instagram_opted_out_at ?? now()),
            'instagram_mention_consented_at' => $mention ? ($post->instagram_mention_consented_at ?? now()) : null,
        ]);

        activity()
            ->causedBy($request->user())
            ->performedOn($post)
            ->withProperties(['type' => 'info', 'allowed' => $allowed, 'mention' => $mention])
            ->log($allowed ? 'aceptó que publiquemos el caso en Instagram' : 'pidió no publicar el caso en Instagram');

        return back()->with('instagram_consent', match (true) {
            ! $allowed => 'Listo, no vamos a publicar el caso en nuestro Instagram. Si ya estaba publicado, lo borramos.',
            $mention => 'Listo, podemos publicar el caso en nuestro Instagram y mencionar tu cuenta.',
            default => 'Listo, podemos publicar el caso en nuestro Instagram, sin mencionar tu cuenta.',
        });
    }
}
