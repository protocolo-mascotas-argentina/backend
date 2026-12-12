<?php

namespace App\Http\Controllers;

use App\Actions\BuildPosterFieldsFromPet;
use App\Actions\GeneratePoster;
use App\Actions\RefinePosterDescription;
use App\Enums\PosterTemplate;
use App\Events\PosterGenerated;
use App\Http\Requests\RefinePosterDescriptionRequest;
use App\Http\Requests\StorePosterImageRequest;
use App\Jobs\GenerateAiPosterForPetJob;
use App\Jobs\GeneratePosterForPetJob;
use App\Models\Pet;
use App\Models\PosterImage;
use App\Models\User;
use App\Utils\SEO\SEOManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PosterStudioController extends Controller
{
    private const MAX_GENERATIONS_PER_USER = 5;

    public function __construct(
        private SEOManager $seoManager,
    ) {}

    public function index(Request $request): View
    {
        $this->applySeo();

        return view('poster-studio.index', [
            'hasPost' => $this->userHasPost($request->user()),
            'limitReached' => $this->hasReachedGenerationLimit($request->user()),
            'generationsUsed' => $this->generationsUsed($request->user()),
            'generationsLimit' => self::MAX_GENERATIONS_PER_USER,
            'templates' => collect(PosterTemplate::cases())->map(fn (PosterTemplate $t): array => [
                'value' => $t->value,
                'label' => $t->label(),
                'intent' => $t->intent(),
                'posterTitle' => $t->posterTitle(),
                'palette' => $t->palette(),
                'allowsReward' => $t->allowsReward(),
                'requiresName' => $t->requiresName(),
                'dateLabel' => $t->dateLabel(),
                'descriptionHints' => $t->descriptionHints(),
            ])->values()->all(),
            'provinces' => array_values(config('biz.geo.states', [])),
        ]);
    }

    private function userHasPost(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->lostPets()->exists()
            || $user->foundPets()->exists()
            || $user->seenPets()->exists();
    }

    private function hasReachedGenerationLimit(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->can('system')) {
            return false;
        }

        return $this->generationsUsed($user) >= self::MAX_GENERATIONS_PER_USER;
    }

    /**
     * Number of times this user has run the generator, counting each submission
     * (a single request may render one poster per uploaded photo) as one use.
     */
    private function generationsUsed(?User $user): int
    {
        if ($user === null) {
            return 0;
        }

        return PosterImage::query()
            ->where('user_id', $user->id)
            ->distinct()
            ->count('submission_uuid');
    }

    public function generate(StorePosterImageRequest $request, GeneratePoster $generator): JsonResponse
    {
        if ($this->hasReachedGenerationLimit($request->user())) {
            return response()->json([
                'limit_reached' => true,
                'message' => 'Llegaste al máximo de '.self::MAX_GENERATIONS_PER_USER.' carteles gratis. '
                    .'Hay otras formas —y mejores— de que tu mascota llegue a más gente: sumate a nuestra '
                    .'comunidad de Telegram y escribinos por WhatsApp, te acompañamos en la búsqueda.',
            ], 429);
        }

        $template = PosterTemplate::from($request->string('template')->toString());

        $focusX = $request->input('focus_x', []);
        $focusY = $request->input('focus_y', []);
        $submissionUuid = (string) Str::uuid();
        $caseKey = BuildPosterFieldsFromPet::caseKey($template, [
            'name' => $request->input('name'),
            'zone' => $request->input('zone'),
            'province' => $request->input('province'),
            'date' => $request->input('date'),
            'phone' => $request->input('phone'),
        ]);

        $posters = [];
        foreach ($request->file('photos', []) as $index => $photo) {
            $poster = $generator->execute(
                $template,
                [$photo->getRealPath()],
                [
                    'name' => $request->input('name'),
                    'gender' => $request->input('gender'),
                    'zone' => $request->input('zone'),
                    'province' => $request->input('province'),
                    'date' => $request->input('date'),
                    'phone' => $request->input('phone'),
                    'instagram' => $request->input('instagram'),
                    'mmn' => $request->input('mmn'),
                    'focus_x' => is_array($focusX) ? ($focusX[$index] ?? null) : null,
                    'focus_y' => is_array($focusY) ? ($focusY[$index] ?? null) : null,
                    'ai_score' => $request->input('ai_score'),
                    'reward' => $request->input('reward'),
                    'description' => $request->input('description'),
                ],
                $request->user(),
                $submissionUuid,
                $caseKey,
            );

            PosterGenerated::dispatch($poster);

            $posters[] = [
                'id' => $poster->id,
                'square_url' => $poster->squareUrl(),
                'vertical_url' => $poster->verticalUrl(),
                'caption_text' => $this->buildInstagramText($template, [
                    'name' => $request->input('name'),
                    'gender' => $request->input('gender'),
                    'zone' => $request->input('zone'),
                    'province' => $request->input('province'),
                    'date' => $request->input('date'),
                    'description' => $request->input('description'),
                    'instagram' => $request->input('instagram'),
                    'mmn' => $request->input('mmn'),
                ]),
            ];
        }

        return response()->json([
            'posters' => $posters,
        ], 201);
    }

    /**
     * @param  array{name:?string,gender:?string,zone:?string,province:?string,date:?string,description:?string,instagram:?string,mmn:mixed}  $fields
     */
    private function buildInstagramText(PosterTemplate $template, array $fields): string
    {
        $name = trim((string) ($fields['name'] ?? ''));
        $gender = match ((string) ($fields['gender'] ?? '')) {
            'F' => 'Hembra',
            'M' => 'Macho',
            default => 'Sexo no determinado',
        };
        $zone = trim((string) ($fields['zone'] ?? '')) ?: 'zona no informada';
        $province = trim((string) ($fields['province'] ?? '')) ?: 'provincia no informada';
        $date = trim((string) ($fields['date'] ?? '')) ?: 'fecha no informada';
        $details = trim((string) ($fields['description'] ?? '')) ?: 'Sin detalles adicionales.';
        $instagram = trim((string) ($fields['instagram'] ?? ''));
        $instagramLine = $instagram !== '' ? '@'.ltrim($instagram, '@')."\n\n" : "\n";
        $mmn = trim((string) ($fields['mmn'] ?? ''));
        $mmnText = $mmn !== '' ? "MMN {$mmn} para seguimiento del caso" : 'Sin número de caso para seguimiento';

        return match ($template) {
            PosterTemplate::Lost => 'BUSCAMOS a '.($name !== '' ? $name : 'esta mascota')."\n"
                ."{$gender}, se perdio en {$zone}, {$province} el {$date}\n"
                ."{$details}\n"
                .$instagramLine
                ."[{$mmnText}]\n\n"
                .'#mascotasperdidas',
            PosterTemplate::Found => "SE BUSCA SU FAMILIA (EN TRANSITO)\n"
                ."{$gender}, encontrada en {$zone}, {$province} el {$date}\n"
                ."{$details}\n"
                .$instagramLine
                ."[{$mmnText}]\n\n"
                .'#mascotasencontradas',
            PosterTemplate::Seen => "QUIEN LA BUSCA? (AVISTAJE NO RETENIDA)\n"
                ."{$gender}, avistada en {$zone}, {$province} el {$date}\n"
                ."{$details}\n"
                .$instagramLine
                ."[{$mmnText}]\n\n"
                .'#mascotasavistadas',
        };
    }

    /**
     * Preload the poster form with the data of an existing case (MMN / pet id).
     */
    public function prefill(Pet $pet, BuildPosterFieldsFromPet $builder): JsonResponse
    {
        $assembled = $builder->execute($pet);

        if ($assembled === null) {
            abort(404);
        }

        return response()->json([
            'template' => $assembled['template']->value,
            ...$assembled['fields'],
            'photo_urls' => $assembled['photo_urls'],
        ]);
    }

    /**
     * One-click, AI-assisted poster for the owner of an existing case.
     * Renders in the background; the browser polls {@see self::quickStatus()}.
     */
    public function quickGenerate(Request $request, Pet $pet): JsonResponse
    {
        $user = $request->user();

        if (! $this->userCanGenerateForPet($user, $pet)) {
            abort(403);
        }

        if ($this->hasReachedGenerationLimit($user)) {
            return response()->json([
                'limit_reached' => true,
                'message' => 'Llegaste al máximo de '.self::MAX_GENERATIONS_PER_USER.' carteles gratis. '
                    .'Escribinos por WhatsApp y te acompañamos en la búsqueda.',
            ], 429);
        }

        if ($pet->hasInvalidPhoto()) {
            return response()->json([
                'message' => 'La foto de esta publicación no es válida para generar un cartel.',
            ], 422);
        }

        $submissionUuid = (string) Str::uuid();

        GeneratePosterForPetJob::dispatch($pet, $submissionUuid, $user->id);

        return response()->json([
            'submission_uuid' => $submissionUuid,
            'status' => 'pending',
        ], 202);
    }

    /**
     * One-click, AI-generated poster (generative backdrop + real photo/logo overlay)
     * for the owner of an existing case. Renders in the background; the browser
     * polls {@see self::quickStatus()} for the shared submission.
     */
    public function quickGenerateAi(Request $request, Pet $pet): JsonResponse
    {
        if (! config('biz.poster_studio.ai_image_enabled', true)) {
            abort(404);
        }

        $user = $request->user();

        if (! $this->userCanGenerateForPet($user, $pet)) {
            abort(403);
        }

        if ($this->hasReachedGenerationLimit($user)) {
            return response()->json([
                'limit_reached' => true,
                'message' => 'Llegaste al máximo de '.self::MAX_GENERATIONS_PER_USER.' carteles gratis. '
                    .'Escribinos por WhatsApp y te acompañamos en la búsqueda.',
            ], 429);
        }

        if ($pet->hasInvalidPhoto()) {
            return response()->json([
                'message' => 'La foto de esta publicación no es válida para generar un cartel.',
            ], 422);
        }

        $submissionUuid = (string) Str::uuid();

        GenerateAiPosterForPetJob::dispatch($pet, $submissionUuid, $user->id);

        return response()->json([
            'submission_uuid' => $submissionUuid,
            'status' => 'pending',
        ], 202);
    }

    /**
     * Report whether the background poster for a submission is ready yet.
     */
    public function quickStatus(Request $request, Pet $pet): JsonResponse
    {
        $user = $request->user();

        if (! $this->userCanGenerateForPet($user, $pet)) {
            abort(403);
        }

        $submissionUuid = $request->string('submission')->toString();

        $posters = PosterImage::query()
            ->where('user_id', $user->id)
            ->where('submission_uuid', $submissionUuid)
            ->get()
            ->map(fn (PosterImage $poster): array => [
                'id' => $poster->id,
                'square_url' => $poster->squareUrl(),
                'vertical_url' => $poster->verticalUrl(),
            ])
            ->all();

        return response()->json([
            'status' => $posters === [] ? 'pending' : 'ready',
            'posters' => $posters,
        ]);
    }

    private function userCanGenerateForPet(?User $user, Pet $pet): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->can('system')) {
            return true;
        }

        $post = $pet->getPostModel();

        return $post !== null && (int) $post->getAttribute('user_id') === (int) $user->id;
    }

    /**
     * Delete a stored poster (its media gallery item and the underlying files).
     * Only the case owner and staff may delete.
     */
    public function deletePoster(Request $request, Pet $pet, Media $media): JsonResponse
    {
        if (! $this->userCanGenerateForPet($request->user(), $pet)) {
            abort(403);
        }

        if ($media->model_type !== Pet::class
            || (int) $media->model_id !== (int) $pet->id
            || $media->collection_name !== 'posters') {
            abort(404);
        }

        $posterImageId = $media->getCustomProperty('poster_image_id');
        if ($posterImageId !== null) {
            $poster = PosterImage::find($posterImageId);
            if ($poster !== null) {
                foreach ([$poster->square_path, $poster->vertical_path, $poster->original_photo_path] as $path) {
                    if ($path) {
                        Storage::disk($poster->disk ?: 'public')->delete($path);
                    }
                }
                $poster->delete();
            }

            // Remove the paired story (vertical) media, if any.
            $pet->getMedia('poster_stories')
                ->filter(fn (Media $story): bool => (int) $story->getCustomProperty('poster_image_id') === (int) $posterImageId)
                ->each->delete();
        }

        $media->delete();

        return response()->json(['deleted' => true]);
    }

    public function refine(RefinePosterDescriptionRequest $request, RefinePosterDescription $action): JsonResponse
    {
        $result = $action->execute(
            PosterTemplate::from($request->string('template')->toString()),
            $request->string('description')->toString(),
            [
                'name' => $request->input('name'),
                'gender' => $request->input('gender'),
                'zone' => $request->input('zone'),
                'province' => $request->input('province'),
                'date' => $request->input('date'),
                'has_phone' => $request->boolean('has_phone'),
                'photo_count' => (int) $request->input('photo_count', 0),
            ],
        );

        return response()->json($result);
    }

    private function applySeo(): void
    {
        $title = 'Generador de posteos para Instagram de mascotas perdidas - Misión Mascota';
        $description = 'Generá posteos y carteles para Instagram de mascotas perdidas, encontradas o avistadas. '
            .'Subí fotos, completá los datos y descargá versiones listas para feed, historia o reel. '
            .'Gratis para usuarios registrados en Argentina.';
        $image = asset('/storage/site/opengraph/poster-studio.jpg');

        $this->seoManager->apply($title, $image, $description);
    }
}
