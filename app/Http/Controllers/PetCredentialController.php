<?php

namespace App\Http\Controllers;

use App\Http\Requests\CredentialMessageRequest;
use App\Mail\CredentialRevealAlertEmail;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\PetCredentialReveal;
use App\Services\Credential\CredentialCardRenderer;
use App\Services\Mail\OutboundMail;
use App\Utils\Enums\CredentialExposure;
use App\Utils\SEO\SEOManager;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The public face of an IDM.
 *
 * What a stranger sees is the family's call: the full card with a button to ask
 * for their contact, the same card gated behind an account, or nothing at all
 * beyond a form to let them know their pet was found.
 */
class PetCredentialController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function show(string $petCredential, Request $request): View|RedirectResponse
    {
        $credential = $this->resolve($petCredential);

        if ($credential === null) {
            abort(404);
        }

        if (is_numeric($petCredential)) {
            return redirect()->route('pet.credential', ['petCredential' => $credential->token], 301);
        }

        $credential->loadMissing(['petable', 'contact', 'location', 'background']);

        $showsData = $credential->showsPetData();
        $showsIdentity = $showsData && $credential->exposure->allowsIdentity($request->user() !== null);

        $pet = $credential->petable;

        $this->seoManager->apply(
            $showsIdentity ? '🪪 IDM '.$credential->pet_name : '🪪 IDM · Misión Mascota',
            $showsIdentity ? $credential->getThumbnailURL() : null,
            'Identificación de Mascota (documento extraoficial) de Misión Mascota.'
        );

        // An issued document is somebody's record, not content to be crawled.
        $this->seoManager->noIndex();

        activity()
            ->causedBy($request->user())
            ->performedOn($credential)
            ->withProperties(['type' => 'info'])
            ->log('visualizó un IDM');

        return view('pets.credential.show', [
            'credential' => $credential,
            'photos' => $showsIdentity ? $this->galleryFor($credential) : [],
            'petCredential' => $credential,
            'pet' => $pet,
            'tags' => $showsIdentity ? ($pet?->visibleTagNames($request->user()) ?? []) : [],
            'background' => $credential->background,
            'status' => $credential->effectiveStatus(),
            'showsIdentity' => $showsIdentity,
            'showsData' => $showsData,
            'isOwner' => $credential->isOwnedBy($request->user()),
            'contactRevealed' => $this->contactRevealed($request, $credential),
        ]);
    }

    /**
     * Someone scanning the card asks for the family's phone. The family is told
     * every single time, and the request is kept.
     */
    public function reveal(string $petCredential, Request $request): RedirectResponse
    {
        $credential = $this->resolveOrFail($petCredential);

        abort_unless($credential->showsPetData(), 404);
        abort_if($credential->exposure === CredentialExposure::Apagada, 403);
        abort_if($credential->exposure === CredentialExposure::Comunidad && $request->user() === null, 403);

        $reveal = $credential->reveals()->create([
            'kind' => PetCredentialReveal::KIND_REVEAL,
            'user_id' => $request->user()?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $this->alertOwner($credential, $reveal);

        $request->session()->push('credential_reveals', $credential->id);

        return back()->with('success', 'Te mostramos los datos de contacto. La familia fue avisada de tu consulta.');
    }

    /**
     * The "apagada" path: no data is shown, the finder leaves a message and the
     * family gets it by email.
     */
    public function message(string $petCredential, CredentialMessageRequest $request): RedirectResponse
    {
        $credential = $this->resolveOrFail($petCredential);

        abort_unless($credential->showsPetData(), 404);

        $reveal = $credential->reveals()->create([
            'kind' => PetCredentialReveal::KIND_MESSAGE,
            'user_id' => $request->user()?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'finder_name' => $request->string('finder_name')->toString(),
            'finder_phone' => $request->string('finder_phone')->toString(),
            'message' => $request->string('message')->toString(),
        ]);

        $this->alertOwner($credential, $reveal);

        return back()->with('success', 'Listo: le avisamos a la familia. Gracias por tomarte el momento.');
    }

    /**
     * The printable card is the product the family bought, so only they (and
     * the team) can pull it.
     */
    public function pdf(string $petCredential, Request $request, CredentialCardRenderer $renderer): Response
    {
        $credential = $this->resolveOrFail($petCredential);

        abort_unless(
            $credential->isOwnedBy($request->user()) || $request->user()?->can('manage posts'),
            403
        );

        abort_unless($credential->showsPetData(), 410, 'Este IDM está vencido. Renovalo para volver a imprimir la credencial.');

        return $renderer->pdf($credential)->download($renderer->filename($credential));
    }

    /**
     * Accepts the three shapes a card is reached by: its unguessable token, the
     * printed IDM number when the family opted in, and the old numeric links.
     */
    private function resolve(string $identifier): ?PetCredential
    {
        if (is_numeric($identifier)) {
            return PetCredential::query()->find((int) $identifier);
        }

        if (PetCredential::isReference($identifier)) {
            return PetCredential::query()
                ->where('direct_access', true)
                ->find(PetCredential::parseReference($identifier));
        }

        return PetCredential::query()->where('token', $identifier)->first();
    }

    private function resolveOrFail(string $identifier): PetCredential
    {
        $credential = $this->resolve($identifier);

        abort_if($credential === null, 404);

        return $credential;
    }

    /**
     * @return bool Whether this visitor already asked for (and got) the contact.
     */
    private function contactRevealed(Request $request, PetCredential $credential): bool
    {
        return in_array($credential->id, (array) $request->session()->get('credential_reveals', []), true);
    }

    private function alertOwner(PetCredential $credential, PetCredentialReveal $reveal): void
    {
        $email = $credential->contact->email;

        if (empty($email)) {
            return;
        }

        try {
            OutboundMail::send(new CredentialRevealAlertEmail($credential, $reveal), $email);
        } catch (Exception $e) {
            logger()->error('Failed sending IDM reveal alert: '.$e->getMessage(), ['credential_id' => $credential->id]);
        }
    }

    /**
     * The identification photos, labelled by the angle they were taken from.
     * The printed card carries only the first one; the rest live here.
     *
     * @return array<int, array{url: string, label: string|null}>
     */
    private function galleryFor(PetCredential $credential): array
    {
        $pet = $credential->petable;

        if (! $pet instanceof Pet) {
            return [];
        }

        $angles = (array) config('biz.pet_photo_angles', []);

        return $pet->publicPhotos()
            ->map(function (Media $media) use ($angles): array {
                $slot = (string) $media->getCustomProperty('slot', '');
                $label = $angles[$slot] ?? null;

                return [
                    'url' => $media->getUrl(),
                    'label' => is_string($label) ? $label : null,
                ];
            })
            ->all();
    }
}
