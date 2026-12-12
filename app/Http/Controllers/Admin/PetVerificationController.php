<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Utils\Animals\AnimalConfig;
use Illuminate\Http\Request;

class PetVerificationController extends Controller
{
    public function __construct(
        private AnimalConfig $animalConfig
    ) {
        //
    }

    public function index()
    {
        $this->authorize('view pet');

        $pets = Pet::query()
            ->with(['lostPet', 'foundPet', 'seenPet'])
            ->where(function ($query) {
                $query->whereNull('coat_color_1')
                    ->orWhereNull('coat_color_2')
                    ->orWhereNull('coat_color_3');
            })
            ->whereNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return view('admin.pets.verification.index', [
            'pets' => $pets,
        ]);
    }

    public function edit(Pet $pet)
    {
        $this->authorize('edit pet');

        $coatColors = $this->animalConfig->getCombinedConfig('colors.coat');
        $coatColorLabels = config('biz.color_labels');

        return view('admin.pets.verification.edit', [
            'pet' => $pet,
            'coatColors' => $coatColors,
            'coatColorLabels' => $coatColorLabels,
        ]);
    }

    public function update(Pet $pet, Request $request)
    {
        $this->authorize('edit pet');

        $validated = $request->validate([
            'coat_color_1' => 'nullable|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'coat_color_2' => 'nullable|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'coat_color_3' => 'nullable|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $changes = [];

        if ($validated['coat_color_1'] !== $pet->coat_color_1) {
            $pet->coat_color_1 = $validated['coat_color_1'];
            $changes[] = 'coat_color_1';
        }

        if ($validated['coat_color_2'] !== $pet->coat_color_2) {
            $pet->coat_color_2 = $validated['coat_color_2'];
            $changes[] = 'coat_color_2';
        }

        if ($validated['coat_color_3'] !== $pet->coat_color_3) {
            $pet->coat_color_3 = $validated['coat_color_3'];
            $changes[] = 'coat_color_3';
        }

        $pet->verified_at = now();
        $pet->save();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties([
                'type' => 'verification',
                'changes' => $changes,
                'colors' => [
                    'coat_color_1' => $pet->coat_color_1,
                    'coat_color_2' => $pet->coat_color_2,
                    'coat_color_3' => $pet->coat_color_3,
                ],
            ])
            ->log('verificó y actualizó colores de pelaje');

        return response()->json([
            'status' => 'OK',
            'message' => 'Pet verified successfully',
        ]);
    }
}
