<?php

namespace App\Http\Controllers;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\SearchWalks\SearchWalkLetter;
use App\Utils\Enums\PostStatus;
use App\Utils\SEO\SEOManager;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Caminatas solidarias de búsqueda: families searching in the same zone walk
 * together, looking for several pets on one route. Families join with a switch
 * on their post; neighbours without a case sign up with their barrio.
 */
class SearchWalksController extends Controller
{
    public function __construct(private SEOManager $seoManager) {}

    public function index(Request $request, WhatsAppLinkGenerator $whatsAppLinkGenerator): View
    {
        $this->rememberLetterReference($request);

        $this->seoManager->apply(
            'Caminatas solidarias de búsqueda - Misión Mascota',
            null,
            'Necesitamos cambiar la forma en que buscamos: familias de la misma zona salen a caminar juntas y buscan a varias mascotas en un mismo recorrido. Sumate a las caminatas de tu zona.'
        );

        $phone = (string) config('biz.whatsapp_support_phone');

        return view('search-walks.index', [
            'posts' => $this->activePostsOfViewer(),
            'volunteer' => auth()->user()?->searchWalkVolunteer()->with('location')->first(),
            'volunteerWhatsAppLink' => $phone !== ''
                ? $whatsAppLinkGenerator->generateLink($phone, 'Hola! Quiero sumarme a las caminatas solidarias de búsqueda en mi zona: ')
                : null,
        ]);
    }

    /**
     * Visitors who scanned a printed letter carry the reference of the case that
     * printed it, so a sign-up that follows can be credited to that letter.
     */
    private function rememberLetterReference(Request $request): void
    {
        $reference = $request->query('ref');
        $id = is_string($reference) ? Pet::parseReference($reference) : null;

        if ($id !== null) {
            $request->session()->put(SearchWalkLetter::REF_SESSION_KEY, Pet::referencePrefix().$id);
        }
    }

    /**
     * The viewer's own active lost and found posts, each one a switch on the page.
     *
     * @return Collection<int, array{pet: Pet, kind: string, opted_in: bool}>
     */
    private function activePostsOfViewer(): Collection
    {
        $user = auth()->user();

        if ($user === null) {
            return collect();
        }

        return collect([LostPet::class, FoundPet::class])
            ->flatMap(fn (string $model) => $model::query()
                ->where('user_id', $user->id)
                ->where('status', PostStatus::ACTIVE->value)
                ->with('petable')
                ->latest()
                ->get())
            ->flatMap(fn (LostPet|FoundPet $post): array => $post->petable instanceof Pet ? [[
                'pet' => $post->petable,
                'kind' => $post instanceof LostPet ? 'Perdido' : 'Encontrado',
                'opted_in' => $post->wantsSearchWalks(),
            ]] : [])
            ->values();
    }
}
