<?php

namespace App\Http\Controllers;

use App\Enums\PetPostAbility;
use App\Http\Requests\StorePetLinkRequest;
use App\Models\Link;
use App\Models\Pet;
use App\Services\Links\PostLinkService;
use App\Utils\Enums\LinkSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Owner-facing management of the external links on a case: the owner curates
 * where else the case is published, staff can do the same on any case.
 *
 * The card posts over ajax, so every outcome answers either as json or as a
 * redirect back to the card, depending on what the caller asked for.
 */
class PetLinksController extends Controller
{
    public function __construct(private PostLinkService $postLinks)
    {
        $this->middleware(['auth', 'verified']);
    }

    public function store(StorePetLinkRequest $request, Pet $pet): RedirectResponse|JsonResponse
    {
        $this->authorize('create', [Link::class, $pet]);

        $post = $pet->getCasePost();

        abort_unless($post !== null, 404);

        if (! $this->postLinks->hasRoom($post)) {
            return $this->failure($request, $pet, 'Este aviso ya alcanzó el máximo de enlaces externos.');
        }

        $user = $request->user();
        $isOwner = $user->can(PetPostAbility::Manage, $post);

        $link = $this->postLinks->add(
            $post,
            $request->string('url')->toString(),
            $request->string('name')->toString() ?: null,
            $isOwner ? LinkSource::OWNER : LinkSource::STAFF,
            $user,
        );

        if ($link === null) {
            return $this->failure($request, $pet, 'No pudimos leer ese enlace. Revisá que esté completo.');
        }

        activity()
            ->causedBy($user)
            ->performedOn($post)
            ->withProperties(['type' => 'info'])
            ->log("agregó un enlace externo a {$link->destinationHost()}");

        $message = $link->isPublished()
            ? 'Enlace agregado y publicado.'
            : 'Enlace agregado. Queda oculto hasta que lo revisemos, porque el sitio no está en nuestra lista de confianza.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'published' => $link->isPublished(),
            ]);
        }

        return $this->back($pet)->with('links_status', $message);
    }

    public function destroy(Request $request, Pet $pet, Link $link): RedirectResponse|JsonResponse
    {
        $post = $pet->getCasePost();

        abort_unless($post !== null, 404);
        abort_unless($link->linkable_id === $post->id && $link->linkable_type === $post->getMorphClass(), 404);

        $this->authorize('delete', $link);

        $link->delete();

        activity()
            ->causedBy($request->user())
            ->performedOn($post)
            ->withProperties(['type' => 'info'])
            ->log("quitó el enlace externo a {$link->destinationHost()}");

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Enlace eliminado.',
            ]);
        }

        return $this->back($pet)->with('links_status', 'Enlace eliminado.');
    }

    /**
     * Maintenance pass over the links of one case: canonical urls, platform
     * backfill, verdicts re-run, duplicates folded. Route-gated to `system`.
     */
    public function repair(Request $request, Pet $pet): RedirectResponse|JsonResponse
    {
        $post = $pet->getCasePost();

        abort_unless($post !== null, 404);

        $report = $this->postLinks->repair($post, $request->boolean('force'));

        $changed = array_values(array_filter($report, fn (array $row) => $row['actions'] !== []));

        $message = $report === []
            ? 'Este aviso no tiene enlaces externos.'
            : count($changed).' de '.count($report).' enlaces actualizados.';

        if ($changed !== []) {
            activity()
                ->causedBy($request->user())
                ->performedOn($post)
                ->withProperties(['type' => 'info'])
                ->log('reparó los enlaces externos del aviso');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'changes' => array_map(fn (array $row) => [
                    'url' => $row['url'],
                    'status' => $row['status'],
                    'actions' => $row['actions'],
                ], $changed),
            ]);
        }

        return $this->back($pet)->with('links_status', $message);
    }

    private function failure(Request $request, Pet $pet, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return $this->back($pet)->with('links_error', $message);
    }

    private function back(Pet $pet): RedirectResponse
    {
        return redirect()->to(route('pet.profile', $pet).'#enlaces');
    }
}
