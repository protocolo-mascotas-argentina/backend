<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Services\HuellarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class HuellarFetchController extends Controller
{
    public function execute(Pet $pet, HuellarService $huellarService): JsonResponse
    {
        $this->authorize('system');

        $admin = auth()->user();

        $result = $huellarService->fetchDetails($pet);

        if (! $result['success']) {
            return response()->json(['status' => 'error', 'msg' => $result['error']], 400);
        }

        $pet->huellar_details = $result['data'];
        $pet->save();

        activity()
            ->causedBy($admin)
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('Consultó detalles en Huellar');

        Log::info("Admin #{$admin->id} fetched Huellar details for pet #{$pet->id}");

        return response()->json(['status' => 'success', 'msg' => 'Detalles de Huellar obtenidos correctamente']);
    }
}
