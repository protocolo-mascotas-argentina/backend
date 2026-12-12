<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ExtractPetFeatures;
use App\Enums\PetFeatureRegion;
use App\Enums\PetFeatureSide;
use App\Enums\PetFeatureSource;
use App\Enums\PetFeatureStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePetFeatureRequest;
use App\Http\Requests\Admin\UpdatePetFeatureRequest;
use App\Models\Pet;
use App\Models\PetFeature;
use App\Services\Media\MediaGate;
use App\Services\PetFeatures\PetFeatureEmbedder;
use App\Services\PetFeatures\PetFeatureInputs;
use App\Services\PetFeatures\PetFeatureQueries;
use App\Services\PetFeatures\PetFeatureResultRows;
use App\Services\PetFeatures\PetFeatureSearch;
use App\Settings\PetFeatureSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One pet's señas particulares, for the team: what the AI found, what staff
 * confirmed, rejected or added, and the cases that share them.
 */
class PetFeaturesController extends Controller
{
    public function __construct(
        private PetFeatureInputs $inputs,
        private PetFeatureEmbedder $embedder,
        private MediaGate $mediaGate,
    ) {}

    public function show(Pet $pet, Request $request, PetFeatureSettings $settings, PetFeatureQueries $queries, PetFeatureSearch $search, PetFeatureResultRows $rows): View
    {
        $this->authorize('view private pet details');

        $features = $pet->identifyingMarks()->with('reviewer')->orderBy('region')->orderByDesc('confidence')->get();
        $similar = null;

        if ($request->boolean('parecidas')) {
            $similar = $search->search($queries->fromPet(
                $pet,
                everywhere: $request->boolean('todas'),
                sameSide: $request->boolean('duplicados'),
                includeClosed: $request->boolean('cerrados'),
            ));

            activity()
                ->causedBy($request->user())
                ->performedOn($pet)
                ->withProperties([
                    'type' => 'info',
                    'everywhere' => $request->boolean('todas'),
                    'same_side' => $request->boolean('duplicados'),
                    'closed' => $request->boolean('cerrados'),
                    'results' => $similar['results']->count(),
                ])
                ->log('buscó casos con señas parecidas');
        }

        return view('admin.pet-features.show', [
            'pet' => $pet,
            'post' => $pet->getCasePost(),
            'enabled' => $settings->enabled,
            'features' => $features,
            'orphaned' => $this->inputs->orphaned($features),
            'stale' => $this->inputs->isStale($pet),
            'photos' => $this->photoUrls($features),
            'similar' => $similar === null ? null : [...$similar, 'rows' => $rows->rows($similar['results'])],
            'regions' => PetFeatureRegion::cases(),
            'sides' => PetFeatureSide::cases(),
            'regionOptions' => collect(PetFeatureRegion::cases())->mapWithKeys(fn (PetFeatureRegion $region): array => [$region->value => $region->label()])->all(),
            'sideOptions' => collect(PetFeatureSide::cases())->mapWithKeys(fn (PetFeatureSide $side): array => [$side->value => $side->label()])->all(),
        ]);
    }

    public function extract(Pet $pet, Request $request, ExtractPetFeatures $extractor): RedirectResponse
    {
        $this->authorize('manage pet features');

        $result = $extractor->execute($pet, force: $request->boolean('force'));

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info', ...$result])
            ->log('extrajo señas particulares con IA');

        return redirect()
            ->route('admin.pet-features.show', $pet)
            ->with($result['error'] !== null ? 'error' : 'success', match ($result['status']) {
                'extracted' => "Listo: {$result['saved']} señas guardadas.",
                'unchanged' => 'Las fotos y la descripción no cambiaron desde la última extracción. Usá "Volver a extraer" para forzarla.',
                'empty' => 'El caso no tiene fotos públicas ni descripción para leer.',
                default => (string) $result['error'],
            });
    }

    public function store(Pet $pet, StorePetFeatureRequest $request): RedirectResponse
    {
        $feature = $pet->identifyingMarks()->create([
            'region' => $request->validated('region'),
            'side' => $request->validated('side'),
            'text' => mb_strtolower(trim((string) $request->validated('text'))),
            'source' => PetFeatureSource::Moderator,
            'status' => PetFeatureStatus::Confirmed,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $this->embedder->embed(collect([$feature]));

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info', 'feature_id' => $feature->id])
            ->log('agregó una seña particular');

        return redirect()
            ->route('admin.pet-features.show', $pet)
            ->with('success', 'Seña agregada.');
    }

    public function update(PetFeature $petFeature, UpdatePetFeatureRequest $request): RedirectResponse
    {
        $before = $petFeature->only(['region', 'side', 'text', 'status']);

        $petFeature->fill($request->safe()->only(['region', 'side', 'text']));

        if ($petFeature->isDirty('text')) {
            $petFeature->text = mb_strtolower(trim($petFeature->text));
        }

        $reworded = $petFeature->isDirty(['region', 'side', 'text']);

        $petFeature->forceFill([
            'status' => $request->validated('status'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            ...($reworded ? ['vector' => null, 'model' => null, 'dimensions' => null] : []),
        ])->save();

        if ($reworded) {
            $this->embedder->embed(collect([$petFeature]));
        }

        activity()
            ->causedBy($request->user())
            ->performedOn($petFeature->pet)
            ->withProperties(['type' => 'info', 'feature_id' => $petFeature->id, 'from' => $before, 'to' => $petFeature->only(['region', 'side', 'text', 'status'])])
            ->log('revisó una seña particular');

        return redirect()
            ->route('admin.pet-features.show', $petFeature->pet_id)
            ->with('success', $petFeature->status === PetFeatureStatus::Rejected ? 'Seña descartada.' : 'Seña confirmada.');
    }

    /**
     * Thumbnails of the photos the features were read from, by media id.
     *
     * @param  Collection<int, PetFeature>  $features
     * @return array<int, string>
     */
    private function photoUrls(Collection $features): array
    {
        return Media::query()
            ->whereIn('id', $features->pluck('media_id')->filter()->unique()->all())
            ->get()
            ->mapWithKeys(fn (Media $media): array => [$media->id => $this->mediaGate->url($media, 'thumb')])
            ->all();
    }
}
