<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Breed;
use App\Models\Pet;
use App\Utils\Animals\AnimalConfig;
use App\Utils\Animals\Breeds;
use App\Utils\Enums\Neutered;
use App\Utils\Enums\Species;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\SimpleExcel\SimpleExcelWriter;

class AdminPetsController extends Controller
{
    public function __construct(
        private AnimalConfig $animalConfig,
        private Breeds $breeds
    ) {
        //
    }

    private function neuteredExportValue(Pet $pet): string
    {
        return match ($pet->is_neutered) {
            Neutered::YES->value => 'Yes',
            Neutered::NO->value => 'No',
            Neutered::UNDETERMINED->value => 'Unknown',
            default => 'S/D',
        };
    }

    public function index(Request $request)
    {
        $this->authorize('view pet');

        $query = Pet::query();

        if ($request->has('local') && $request->boolean('local')) {
            $this->applyGeofence($query);
        }

        if ($request->has('assigned') && $request->boolean('assigned')) {
            $query->whereIn('pets.id', function ($subquery) {
                $subquery->select('lost_pets.petable_id')
                    ->from('lost_pets')
                    ->join('gathering_lost_pet', 'gathering_lost_pet.lost_pet_id', '=', 'lost_pets.id')
                    ->where('lost_pets.petable_type', Pet::class)
                    ->union(
                        DB::table('found_pets')
                            ->select('found_pets.petable_id')
                            ->join('found_pet_gathering', 'found_pet_gathering.found_pet_id', '=', 'found_pets.id')
                            ->where('found_pets.petable_type', Pet::class)
                    );
            });
        }

        // Filter by status - optimized with WHERE IN subquery to avoid cartesian product
        if ($request->filled('status')) {
            $status = $request->input('status');

            $query->whereIn('pets.id', function ($subquery) use ($status) {
                $subquery->select('petable_id')
                    ->from('lost_pets')
                    ->where('petable_type', Pet::class)
                    ->where('status', $status)
                    ->union(
                        DB::table('found_pets')
                            ->select('petable_id')
                            ->where('petable_type', Pet::class)
                            ->where('status', $status)
                    )
                    ->union(
                        DB::table('seen_pets')
                            ->select('petable_id')
                            ->where('petable_type', Pet::class)
                            ->where('status', $status)
                    );
            });
        }

        // Filter by expiry status - optimized with WHERE IN subquery
        if ($request->has('expired') && $request->boolean('expired')) {
            $query->whereIn('pets.id', function ($subquery) {
                $subquery->select('petable_id')
                    ->from('lost_pets')
                    ->where('petable_type', Pet::class)
                    ->where('expires_at', '<', now())
                    ->union(
                        DB::table('found_pets')
                            ->select('petable_id')
                            ->where('petable_type', Pet::class)
                            ->where('expires_at', '<', now())
                    );
            });
        }

        // Filter by expires soon (within 3 days) - optimized with WHERE IN subquery
        if ($request->has('expires_soon') && $request->boolean('expires_soon')) {
            $now = now();
            $threeDaysFromNow = now()->addDays(3);

            $query->whereIn('pets.id', function ($subquery) use ($now, $threeDaysFromNow) {
                $subquery->select('petable_id')
                    ->from('lost_pets')
                    ->where('petable_type', Pet::class)
                    ->whereBetween('expires_at', [$now, $threeDaysFromNow])
                    ->union(
                        DB::table('found_pets')
                            ->select('petable_id')
                            ->where('petable_type', Pet::class)
                            ->whereBetween('expires_at', [$now, $threeDaysFromNow])
                    );
            });
        }

        if ($request->has('export') && $request->boolean('export')) {
            // For export, eager load all relationships
            $query->with(['lostPet.location', 'foundPet.location', 'seenPet']);
            $pets = $query->orderBy('created_at', 'desc')->get();

            $exportData = $pets->map(function ($pet) {
                return [
                    'ID' => $pet->id,
                    'Nombre' => $pet->name,
                    'Sexo' => $pet->gender,
                    'Especie' => $pet->species,
                    'Raza' => $pet->breed ?? 'S/D',
                    'Tamaño' => $pet->size,
                    'Nacimiento' => $pet->date_of_birth ? $pet->date_of_birth->toDateString() : 'S/D',
                    'Esterilizada' => $this->neuteredExportValue($pet),
                    'Reportada' => $pet->created_at->toDateTimeString(),
                    'Extraviada' => $pet->getPostModel()?->lost_at?->toDateTimeString(),
                    'Encontrada' => $pet->getPostModel()?->found_at?->toDateTimeString(),
                    'Avistada' => $pet->getPostModel()?->seen_at?->toDateTimeString(),
                    'Provincia' => $pet->getPostModel()?->location?->state,
                    'Codigo Postal' => $pet->getPostModel()?->location?->postal_code,
                    'Zona' => $pet->getPostModel()?->location?->friendly_address,
                    'Domicilio' => $pet->getPostModel()?->location?->full_address,
                ];
            });

            $filename = 'pets_export_'.now()->format('Y_m_d_H_i_s').'.xlsx';
            $tempFile = tempnam(sys_get_temp_dir(), 'pets_export_').'.xlsx';

            $writer = SimpleExcelWriter::create($tempFile);
            $writer->addRows($exportData->toArray());
            $writer->close();

            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend();
        }

        // Eager load relationships (location uses accessors so we can't use selective columns)
        // Also load petable to avoid N+1 when getThumbnailURL() checks hasInvalidPhoto()
        $query->with([
            'lostPet:id,petable_id,petable_type,status,location_id,token',
            'lostPet.location',
            'lostPet.petable:id,photo_invalid_at,photo_invalid_reason',
            'foundPet:id,petable_id,petable_type,status,location_id,token',
            'foundPet.location',
            'foundPet.petable:id,photo_invalid_at,photo_invalid_reason',
            'seenPet:id,petable_id,petable_type,token',
            'seenPet.petable:id,photo_invalid_at,photo_invalid_reason',
        ]);

        // Order by pets.id which has a primary key index for better performance
        // Use table prefix to avoid ambiguity when joined
        $pets = $query->orderBy('pets.id', 'desc')->simplePaginate(30);

        $petsCount = $pets->count();

        // Cache stats for 1 hour to avoid expensive queries on every page load
        $totalPets = Cache::remember('admin.pets.total_count', 3600, function () {
            return Pet::count();
        });

        $assignedPetsCount = Cache::remember('admin.pets.assigned_count', 3600, function () {
            return Pet::whereHas('lostPet.gatherings')->count();
        });

        return view('admin.pets.index', [
            'pets' => $pets,
            'petsCount' => $petsCount,
            'totalPets' => $totalPets,
            'assignedPetsCount' => $assignedPetsCount,
        ]);
    }

    public function edit(Pet $pet)
    {
        $this->authorize('edit pet');

        $breeds = $this->breeds->getValues(Species::from($pet->species));
        $coatColors = $this->animalConfig->getCombinedConfig('colors.coat');
        $eyesColors = $this->animalConfig->getCombinedConfig('colors.eyes');
        $collarColors = $this->animalConfig->getCombinedConfig('colors.collar');

        $isSeenPet = $pet->seenPet !== null;

        return view('admin.pets.edit', [
            'pet' => $pet,
            'breeds' => $breeds,
            'coatColors' => $coatColors,
            'eyesColors' => $eyesColors,
            'collarColors' => $collarColors,
            'isSeenPet' => $isSeenPet,
            'instagramPosts' => request()->user()?->can('system')
                ? $pet->instagramPosts()->with('user')->latest('id')->limit(5)->get()
                : null,
            'identifyingMarks' => request()->user()?->can('view private pet details')
                ? $pet->identifyingMarks()->searchable()->orderBy('region')->get()
                : null,
        ]);
    }

    public function update(Pet $pet, Request $request)
    {
        $this->authorize('edit pet');

        $validated = $request->validate([
            'breed_id' => 'nullable|integer',
            'is_pure_bred' => 'required|string|in:Y,N',
            'coat_color_1' => 'required|string|max:7|min:7',
            'coat_color_2' => 'required|string|max:7|min:7',
            'coat_color_3' => 'required|string|max:7|min:7',
            'eyes_color' => 'required|string|max:7|min:7',
            'size' => 'required|numeric',
            'coat_length' => 'required|numeric',
            'tail_length' => 'nullable|numeric',
            'breed' => 'string|nullable',
            'description' => 'string|nullable',
            'date_of_birth' => 'date|required',
            'gender' => 'required|string|in:M,F'.($pet->seenPet !== null ? ',U' : ''),
            'neutered' => 'nullable|string|in:Y,N,U',
            'collar' => 'required|string|in:Y,N,U',
            'collar_color' => 'nullable|string|required_if:collar,Y',
            'collar_description' => 'nullable|string|required_if:collar,Y',
            'idtag' => 'required|string|in:Y,N,U',
            'idtag_description' => 'nullable|string|required_if:idtag,Y',
        ]);

        $breedId = $request->get('breed_id');
        $isPureBred = $request->get('is_pure_bred') == 'Y';
        $coatColor1 = $request->get('coat_color_1');
        $coatColor2 = $request->get('coat_color_2');
        $coatColor3 = $request->get('coat_color_3');
        $eyesColor = $request->get('eyes_color');
        $coatLength = $request->get('coat_length');
        $tailLength = $request->get('tail_length');
        $size = $request->get('size');
        $breed = $request->get('breed');
        $description = $request->get('description');
        $dateOfBirth = $request->get('date_of_birth');
        $neutered = $request->get('neutered');
        $collar = $request->get('collar');
        $collarColor = $request->get('collar_color');
        $collarDescription = $request->get('collar_description');
        $idtag = $request->get('idtag');
        $idtagDescription = $request->get('idtag_description');

        if ($coatColor1 === '#00ff00') {
            $coatColor1 = null;
        }
        if ($coatColor2 === '#00ff00') {
            $coatColor2 = null;
        }
        if ($coatColor3 === '#00ff00') {
            $coatColor3 = null;
        }
        if ($eyesColor === '#00ff00') {
            $eyesColor = null;
        }

        $pet->gender = $request->get('gender');
        $pet->coat_color_1 = $coatColor1;
        $pet->coat_color_2 = $coatColor2;
        $pet->coat_color_3 = $coatColor3;
        $pet->eyes_color = $eyesColor;
        $pet->coat_length = $coatLength;
        $pet->is_neutered = $neutered;

        $pet->collar = $collar;
        $pet->collar_color = $collarColor;
        $pet->collar_description = $collarDescription;
        $pet->idtag = $idtag;
        $pet->idtag_description = $idtagDescription;

        if (! is_null($size)) {
            $pet->size = $size;
        }

        $pet->tail_length = $tailLength;

        if (is_null($pet->breed)) {
            $pet->breed = $breed;
        }

        $dateOfBirthCarbon = Carbon::parse($dateOfBirth);
        if ($dateOfBirthCarbon != $pet->date_of_birth) {
            $pet->date_of_birth = $dateOfBirthCarbon;
        }

        if (! empty($description)) {
            $pet->description = $description;
        }

        if (! empty($isPureBred)) {
            $pet->is_pure_bred = $isPureBred;
        }

        $breed = Breed::find($breedId);
        $pet->breed_id = $breed->id ?? null;
        $pet->breed = $breed->name ?? null;

        $pet->save();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('editó datos de mascota');

        return response()->json(['status' => 'OK', 'redirect' => route('pet.profile', $pet)]);
    }

    private function applyGeofence($query): void
    {
        if (auth()->check()) {
            $lat = auth()->user()->lat;
            $lng = auth()->user()->lng;
            $radius = auth()->user()->radius;

            if (empty($lat) || empty($lng) || empty($radius)) {
                return;
            }

            $query->where(function ($query) use ($lat, $lng, $radius) {
                $query->whereHas('lostPet.location', function ($query) use ($lat, $lng, $radius) {
                    $query->geofence($lat, $lng, 0, $radius);
                });

                $query->orWhereHas('foundPet.location', function ($query) use ($lat, $lng, $radius) {
                    $query->geofence($lat, $lng, 0, $radius);
                });

                $query->orWhereHas('seenPet.location', function ($query) use ($lat, $lng, $radius) {
                    $query->geofence($lat, $lng, 0, $radius);
                });
            });
        }
    }
}
