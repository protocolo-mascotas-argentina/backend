<?php

namespace App\Http\Controllers;

use App\Services\Feed\PetWallFeed;
use App\Services\Posts\PetPostFilters;
use App\Services\Posts\PetPostQuery;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;

class BrowsePetsController extends Controller
{
    public const PER_PAGE = 24;

    public function __construct(
        private SEOManager $seoManager,
        private PetWallFeed $wallFeed,
        private PetPostQuery $petPosts,
    ) {}

    public const GUEST_LOOKUP_LIMIT = 5;

    /**
     * The grid of cases. Reading the query string, building the query and
     * naming the filters back to the visitor are three jobs, and only the last
     * one belongs here.
     */
    public function index(Request $request)
    {
        if (! auth()->check() && $request->header('X-Browse-Ajax')) {
            $lookups = (int) session('guest_browse_lookups', 0);

            if ($lookups >= self::GUEST_LOOKUP_LIMIT) {
                return response()->json(['limited' => true]);
            }

            session(['guest_browse_lookups' => $lookups + 1]);
        }

        $filters = PetPostFilters::fromBrowseRequest($request);

        $pets = $this->petPosts->paginate($filters, self::PER_PAGE)->withQueryString();

        $coatColorLabels = config('biz.color_labels');
        $activeFilters = $this->buildActiveFilters($filters, $coatColorLabels);

        $viewData = [
            'pets' => $pets,
            'states' => config('biz.geo.states'),
            'condition' => $filters->kind->value,
            'species' => $filters->species,
            'gender' => $filters->gender,
            'state' => $filters->state,
            'sort' => $filters->sortDescending ? 'newest' : 'oldest',
            'size' => $filters->size,
            'coatLength' => $filters->coatLength,
            'tailLength' => $filters->tailLength,
            'breed' => $filters->breedName,
            'includeExpired' => in_array(PostStatus::EXPIRED->value, $filters->statuses, true),
            'includeReunited' => in_array(PostStatus::REUNITED->value, $filters->statuses, true),
            'coatColor1' => $filters->coatColors[1] ?? null,
            'coatColor2' => $filters->coatColors[2] ?? null,
            'coatColor3' => $filters->coatColors[3] ?? null,
            'colorTolerance' => $filters->colorTolerance->value,
            'coatColors' => config('biz.colors.coat'),
            'coatColorLabels' => $coatColorLabels,
            'activeFilters' => $activeFilters,
        ];

        if ($request->header('X-Browse-Ajax')) {
            return response()->json([
                'html' => view('browse.partials._results', $viewData)->render(),
                'total' => $pets->total(),
                'activeFilters' => $activeFilters,
            ]);
        }

        return view('browse.index', $viewData);
    }

    public const MASONRY_PER_PAGE = 30;

    /**
     * Pinterest-style masonry exploration: mixes lost, found and seen posts.
     * Renders the initial chunk; subsequent chunks load via {@see masonryFetch()}.
     * Guests get a static wireframe + auth CTA — real content is auth-only.
     */
    public function masonry(Request $request)
    {
        $this->seoManager->apply(
            'Mosaico de Mascotas Perdidas, Encontradas y Avistadas',
            asset('/storage/site/opengraph/listado-perdidas.png'),
            'Explorá en un mosaico visual a todas las mascotas perdidas, encontradas y avistadas reportadas por la comunidad de Misión Mascota.',
        );

        if (! auth()->check()) {
            return view('browse.masonry-guest');
        }

        [$pets, $nextCursor] = $this->wallFeed->chunk(null, self::MASONRY_PER_PAGE);

        return view('browse.masonry', [
            'pets' => $pets,
            'nextCursor' => $nextCursor !== null ? $this->wallFeed->encodeCursor($nextCursor) : null,
        ]);
    }

    /**
     * JSON endpoint that returns the next masonry chunk for infinite scroll.
     * Auth-only; guests receive 401.
     */
    public function masonryFetch(Request $request)
    {
        if (! auth()->check()) {
            return response()->json(['error' => 'unauthenticated'], 401);
        }

        $cursor = $this->wallFeed->decodeCursor((string) $request->get('cursor', ''));

        [$pets, $nextCursor] = $this->wallFeed->chunk($cursor, self::MASONRY_PER_PAGE);

        $html = '';
        foreach ($pets as $pet) {
            $html .= view('browse.partials._masonry-pin', ['pet' => $pet])->render();
        }

        return response()->json([
            'html' => $html,
            'cursor' => $nextCursor !== null ? $this->wallFeed->encodeCursor($nextCursor) : null,
            'done' => $nextCursor === null,
        ]);
    }

    /**
     * The filters in force, worded for the chips above the grid.
     *
     * @param  array<string, string>  $colorLabels
     * @return array<string, string>
     */
    private function buildActiveFilters(PetPostFilters $filters, array $colorLabels): array
    {
        $conditionLabels = ['lost' => 'Perdidas', 'found' => 'Encontradas', 'seen' => 'Avistadas'];
        $chips = ['condition' => $conditionLabels[$filters->kind->value]];

        if ($filters->species === Species::DOG->value) {
            $chips['species'] = 'Perros';
        } elseif ($filters->species === Species::CAT->value) {
            $chips['species'] = 'Gatos';
        }

        if ($filters->gender === 'M') {
            $chips['gender'] = 'Machos';
        } elseif ($filters->gender === 'F') {
            $chips['gender'] = 'Hembras';
        }

        if ($filters->state !== null) {
            $chips['state'] = $filters->state;
        }

        if (in_array(PostStatus::EXPIRED->value, $filters->statuses, true)) {
            $chips['include_expired'] = 'Incluye vencidas';
        }

        if (in_array(PostStatus::REUNITED->value, $filters->statuses, true)) {
            $chips['include_reunited'] = 'Incluye reencontradas';
        }

        $sizeLabels = [1 => 'Muy Pequeño', 2 => 'Pequeño', 3 => 'Mediano', 4 => 'Grande', 5 => 'Muy Grande'];
        if ($filters->size !== null && isset($sizeLabels[$filters->size])) {
            $chips['size'] = $sizeLabels[$filters->size];
        }

        $coatLengthLabels = [0 => 'Sin pelo', 1 => 'Corto', 2 => 'Medio', 3 => 'Largo'];
        if ($filters->coatLength !== null && isset($coatLengthLabels[$filters->coatLength])) {
            $chips['coat_length'] = $coatLengthLabels[$filters->coatLength];
        }

        $tailLengthLabels = [0 => 'Cortada', 1 => 'Natural'];
        if ($filters->tailLength !== null && isset($tailLengthLabels[$filters->tailLength])) {
            $chips['tail_length'] = $tailLengthLabels[$filters->tailLength];
        }

        if ($filters->breedName !== null) {
            $chips['breed'] = 'Raza: '.$filters->breedName;
        }

        foreach ($filters->coatColors as $slot => $color) {
            $chips['coat_color_'.$slot] = "Color {$slot}: ".($colorLabels[$color] ?? $color);
        }

        if ($filters->coatColors !== []) {
            $chips['color_tolerance'] = 'Tolerancia: '.$filters->colorTolerance->label();
        }

        return $chips;
    }
}
