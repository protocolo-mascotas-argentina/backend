<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateGatheringCaseStatusRequest;
use App\Models\Gathering;
use App\Models\LostPet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GatheringLostPetController extends GatheringCaseController
{
    /**
     * Assign a gathering to help with a lost pet.
     */
    public function attach(Request $request, Gathering $gathering, LostPet $lostPet): RedirectResponse|JsonResponse
    {
        return $this->attachCase($request, $gathering, $lostPet);
    }

    /**
     * Remove a gathering assignment from a lost pet.
     */
    public function detach(Request $request, Gathering $gathering, LostPet $lostPet): RedirectResponse|JsonResponse
    {
        return $this->detachCase($request, $gathering, $lostPet);
    }

    /**
     * Update the status or notes of a gathering-lost pet assignment.
     */
    public function updateStatus(UpdateGatheringCaseStatusRequest $request, Gathering $gathering, LostPet $lostPet): RedirectResponse
    {
        return $this->updateCaseStatus($request, $gathering, $lostPet);
    }
}
