<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CompletePetAttributes;
use App\Actions\RescanPetMatches;
use App\Enums\CaseType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PetTriagePatchRequest;
use App\Models\Pet;
use App\Services\PetTriage\Checks\PetTriageCheck;
use App\Services\PetTriage\PetTriageValidatorService;
use App\Utils\Animals\AnimalConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PetTriageController extends Controller
{
    public function __construct(
        private PetTriageValidatorService $triageValidator,
        private AnimalConfig $animalConfig,
        private RescanPetMatches $rescanPetMatches
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('view pet');

        $checks = $this->triageValidator->allChecks();
        $currentCheck = $this->resolveCheck($request, $checks);

        $petsQuery = Pet::query()
            ->with(['lostPet.petable.media', 'foundPet.petable.media', 'seenPet.petable.media'])
            ->where(function (Builder $query): void {
                $query->whereHas('lostPet')->orWhereHas('foundPet')->orWhereHas('seenPet');
            })
            ->orderBy('created_at', 'desc');

        if ($currentCheck !== null) {
            $petsQuery->where(function (Builder $query) use ($checks, $currentCheck): void {
                $checks[$currentCheck]->applyMissingConstraint($query);
            });
        } else {
            $this->triageValidator->applyAnyMissingConstraint($petsQuery);
        }

        $pets = $petsQuery->paginate(30)->withQueryString();

        $petMissingChecks = $pets->getCollection()
            ->mapWithKeys(fn (Pet $pet): array => [$pet->id => $this->triageValidator->missingChecksForPet($pet)])
            ->all();

        $petCaseTypes = $pets->getCollection()
            ->mapWithKeys(fn (Pet $pet): array => [$pet->id => $this->caseTypeFor($pet)])
            ->all();

        $petPhotos = $pets->getCollection()
            ->mapWithKeys(fn (Pet $pet): array => [$pet->id => $this->photosFor($pet)])
            ->all();

        $petAiFields = $pets->getCollection()
            ->mapWithKeys(fn (Pet $pet): array => [$pet->id => array_fill_keys(array_keys($pet->ai_attributes ?? []), true)])
            ->all();

        return view('admin.pets.triage.index', [
            'pets' => $pets,
            'checks' => $checks,
            'currentCheck' => $currentCheck,
            'pendingByCheck' => $this->pendingByCheck($checks),
            'petMissingChecks' => $petMissingChecks,
            'petCaseTypes' => $petCaseTypes,
            'petPhotos' => $petPhotos,
            'petAiFields' => $petAiFields,
            'coatColors' => $this->animalConfig->getCombinedConfig('colors.coat'),
            'coatColorLabels' => config('biz.color_labels'),
            'sizeOptions' => [
                1 => 'Mini / Toy',
                2 => 'Pequeño',
                3 => 'Mediano',
                4 => 'Grande',
                5 => 'Gigante',
            ],
            'coatLengthOptions' => [
                0 => 'Sin pelo',
                1 => 'Pelo corto',
                2 => 'Pelo medio',
                3 => 'Pelo largo',
            ],
        ]);
    }

    /**
     * @param  array<string, PetTriageCheck>  $checks
     */
    private function resolveCheck(Request $request, array $checks): ?string
    {
        $check = (string) $request->query('check');

        return array_key_exists($check, $checks) ? $check : null;
    }

    /**
     * How many published cases are still missing each individual field, so the
     * moderator can pick the shortest queue first.
     *
     * @param  array<string, PetTriageCheck>  $checks
     * @return array<string, int>
     */
    private function pendingByCheck(array $checks): array
    {
        $pending = [];

        foreach ($checks as $key => $check) {
            $pending[$key] = Pet::query()
                ->where(function (Builder $query): void {
                    $query->whereHas('lostPet')->orWhereHas('foundPet')->orWhereHas('seenPet');
                })
                ->where(function (Builder $query) use ($check): void {
                    $check->applyMissingConstraint($query);
                })
                ->count();
        }

        return $pending;
    }

    private function caseTypeFor(Pet $pet): ?CaseType
    {
        return match (true) {
            $pet->lostPet !== null => CaseType::Lost,
            $pet->foundPet !== null => CaseType::Found,
            $pet->seenPet !== null => CaseType::Seen,
            default => null,
        };
    }

    /**
     * Case photos flattened to thumbnail/full pairs so the view does not have to
     * branch on which post type the pet belongs to.
     *
     * @return array<int, array{thumb: string, full: string}>
     */
    private function photosFor(Pet $pet): array
    {
        $gallery = $pet->lostPet ?? $pet->foundPet;

        if ($gallery !== null) {
            return collect($gallery->getGalleryURLs('thumb'))
                ->take(4)
                ->map(fn (string $url): array => ['thumb' => $url, 'full' => $url])
                ->values()
                ->all();
        }

        $seen = $pet->seenPet;
        $thumbnail = $seen?->getThumbnailURL();

        if ($seen === null || $thumbnail === null) {
            return [];
        }

        return [[
            'thumb' => $thumbnail,
            'full' => $seen->getPictureURL() ?? $thumbnail,
        ]];
    }

    /**
     * Run the AI attribute completion for a single pet, on demand, from the
     * triage screen. Same action the form pipeline queues automatically; here it
     * runs inline so the moderator sees the outcome right away.
     */
    public function complete(Pet $pet, Request $request, CompletePetAttributes $completer): JsonResponse
    {
        $this->authorize('edit pet');

        $result = $completer->execute($pet, force: $request->boolean('force'));

        if ($result['error'] !== null) {
            return response()->json([
                'status' => 'error',
                'message' => $result['error'],
            ], 422);
        }

        if ($result['changes'] !== []) {
            $this->rescanPetMatches->execute($pet);

            activity()
                ->causedBy($request->user())
                ->performedOn($pet)
                ->withProperties([
                    'type' => 'triage',
                    'check' => 'ai_completion',
                    'source' => $result['source'],
                    'changes' => $result['changes'],
                    'skipped' => $result['skipped'],
                    'pending_checks' => $result['pending_checks'],
                ])
                ->log('completó datos con IA desde triage de mascotas');
        }

        return response()->json([
            'status' => 'ok',
            'source' => $result['source'],
            'changes' => $result['changes'],
            'skipped' => $result['skipped'],
            'pending_checks' => $result['pending_checks'],
            'is_complete' => empty($result['pending_checks']),
        ]);
    }

    public function patch(Pet $pet, PetTriagePatchRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $result = $this->triageValidator->patch(
                $pet,
                (string) $validated['check'],
                (array) $validated['data']
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }

        if ($result['changes'] !== []) {
            $this->rescanPetMatches->execute($pet);
        }

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties([
                'type' => 'triage',
                'check' => $validated['check'],
                'changes' => $result['changes'],
                'pending_checks' => $result['pending_checks'],
            ])
            ->log('actualizó datos desde triage de mascotas');

        return response()->json([
            'status' => 'ok',
            'changes' => $result['changes'],
            'pending_checks' => $result['pending_checks'],
            'is_complete' => empty($result['pending_checks']),
        ]);
    }
}
