<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLostPetSightseeingRequest;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\QuickSightseeing;
use App\Utils\Enums\SightseeingVisibility;
use App\Utils\Enums\Species;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LostPetSightseeingController extends Controller
{
    public function create(Pet $pet): View
    {
        $this->authorize('manage posts');

        abort_unless($pet->lostPet, 404, 'La mascota no tiene un post de perdida.');

        return view('admin.pets.sightseeing-create', [
            'pet' => $pet,
            'lostPet' => $pet->lostPet,
            'googleMapsApiKey' => config('services.google.apikey-js'),
        ]);
    }

    public function store(AdminLostPetSightseeingRequest $request, Pet $pet): RedirectResponse
    {
        abort_unless($pet->lostPet, 404);

        $lostPet = $pet->lostPet;
        $admin = $request->user();
        $eventId = date('Ymd').'-QM-'.Str::random(20);

        $species = match ($pet->species) {
            Species::DOG->value => 'DOG',
            Species::CAT->value => 'CAT',
            default => 'DOG',
        };

        $gender = in_array($pet->gender, ['M', 'F'], true) ? $pet->gender : 'U';

        $quickSightseeing = DB::transaction(function () use ($request, $lostPet, $admin, $eventId, $species, $gender) {
            $formSubmission = FormSubmission::create([
                'type' => 'QS',
                'form_id' => 'admin-manual-sighting-v1',
                'event_id' => $eventId,
                'payload' => json_encode([
                    'admin_user_id' => $admin->id,
                    'lost_pet_id' => $lostPet->id,
                    'pet_id' => $lostPet->petable_id,
                    'description' => $request->input('description'),
                    'manual_location' => $request->input('manual_location'),
                    'gps_latitude' => $request->input('gps_latitude'),
                    'gps_longitude' => $request->input('gps_longitude'),
                    'seen_at' => $request->input('seen_at'),
                ]),
                'user_id' => $admin->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $quickSightseeing = QuickSightseeing::create([
                'seen_at' => Carbon::parse($request->input('seen_at')),
                'description' => $request->input('description'),
                'gps_latitude' => $request->input('gps_latitude'),
                'gps_longitude' => $request->input('gps_longitude'),
                'gps_accuracy' => null,
                'manual_location' => $request->input('manual_location'),
                'species' => $species,
                'gender' => $gender,
                'visibility' => SightseeingVisibility::Auth,
                'form_submission_id' => $formSubmission->id,
                'user_id' => $admin->id,
                'linked_post_id' => $lostPet->id,
                'linked_post_type' => LostPet::class,
                'linked_at' => now(),
                'linked_by' => $admin->id,
            ]);

            if ($request->hasFile('photo')) {
                $quickSightseeing->addMediaFromRequest('photo')->toMediaCollection('photos');
            }

            return $quickSightseeing;
        });

        activity()
            ->causedBy($admin)
            ->performedOn($lostPet)
            ->withProperties([
                'quick_sightseeing_id' => $quickSightseeing->id,
                'event_id' => $eventId,
                'gps_latitude' => $request->input('gps_latitude'),
                'gps_longitude' => $request->input('gps_longitude'),
            ])
            ->log("agregó manualmente un avistamiento a la mascota perdida #{$lostPet->id}");

        return redirect()->route('admin.pets.edit', $pet)
            ->with('status', 'Avistamiento agregado exitosamente.');
    }
}
