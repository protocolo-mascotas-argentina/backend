<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Services\HuellarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class QuickSightseeingHuellarController extends Controller
{
    public function fetch(FormSubmission $formSubmission, HuellarService $huellarService): JsonResponse
    {
        $this->authorize('system');

        $quickSightseeing = $formSubmission->quickSightseeing;

        if (! $quickSightseeing) {
            return response()->json(['status' => 'error', 'msg' => 'No se encontró el avistamiento rápido asociado'], 404);
        }

        $admin = auth()->user();

        $result = $huellarService->fetchDetailsForQuickSightseeing($quickSightseeing);

        if (! $result['success']) {
            return response()->json(['status' => 'error', 'msg' => $result['error']], 400);
        }

        $quickSightseeing->huellar_details = $result['data'];
        $quickSightseeing->save();

        activity()
            ->causedBy($admin)
            ->performedOn($quickSightseeing)
            ->withProperties(['type' => 'info'])
            ->log('Consultó detalles en Huellar para avistamiento rápido');

        Log::info("Admin #{$admin->id} fetched Huellar details for quick sightseeing #{$quickSightseeing->id}");

        return response()->json(['status' => 'success', 'msg' => 'Detalles de Huellar obtenidos correctamente']);
    }

    public function update(FormSubmission $formSubmission, Request $request): JsonResponse
    {
        $this->authorize('system');

        $quickSightseeing = $formSubmission->quickSightseeing;

        if (! $quickSightseeing) {
            return response()->json(['status' => 'error', 'msg' => 'No se encontró el avistamiento rápido asociado'], 404);
        }

        $request->validate([
            'huellar_details' => ['required', 'string'],
        ]);

        $decoded = json_decode($request->input('huellar_details'), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json([
                'status' => 'error',
                'msg' => 'El JSON proporcionado no es válido: '.json_last_error_msg(),
            ], 422);
        }

        $admin = auth()->user();

        $quickSightseeing->huellar_details = $decoded;
        $quickSightseeing->save();

        activity()
            ->causedBy($admin)
            ->performedOn($quickSightseeing)
            ->withProperties(['type' => 'info'])
            ->log('Editó detalles de Huellar manualmente para avistamiento rápido');

        Log::info("Admin #{$admin->id} manually edited Huellar details for quick sightseeing #{$quickSightseeing->id}");

        return response()->json(['status' => 'success', 'msg' => 'Detalles de Huellar actualizados correctamente']);
    }
}
