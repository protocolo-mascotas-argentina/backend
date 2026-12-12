<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HuellarEditController extends Controller
{
    public function update(Pet $pet, Request $request): JsonResponse
    {
        $this->authorize('system');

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

        $pet->huellar_details = $decoded;
        $pet->save();

        activity()
            ->causedBy($admin)
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('Editó detalles de Huellar manualmente');

        Log::info("Admin #{$admin->id} manually edited Huellar details for pet #{$pet->id}");

        return response()->json(['status' => 'success', 'msg' => 'Detalles de Huellar actualizados correctamente']);
    }
}
