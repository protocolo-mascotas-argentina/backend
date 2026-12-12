<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateGatheringCaseStatusRequest;
use App\Models\FoundPet;
use App\Models\Gathering;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GatheringFoundPetController extends GatheringCaseController
{
    /**
     * Assign a gathering to help a found pet get back to its family.
     */
    public function attach(Request $request, Gathering $gathering, FoundPet $foundPet): RedirectResponse|JsonResponse
    {
        return $this->attachCase($request, $gathering, $foundPet);
    }

    /**
     * Remove a gathering assignment from a found pet.
     */
    public function detach(Request $request, Gathering $gathering, FoundPet $foundPet): RedirectResponse|JsonResponse
    {
        return $this->detachCase($request, $gathering, $foundPet);
    }

    /**
     * Update the status or notes of a gathering-found pet assignment.
     */
    public function updateStatus(UpdateGatheringCaseStatusRequest $request, Gathering $gathering, FoundPet $foundPet): RedirectResponse
    {
        return $this->updateCaseStatus($request, $gathering, $foundPet);
    }
}
