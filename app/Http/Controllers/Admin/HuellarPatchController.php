<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Services\HuellarPetPatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class HuellarPatchController extends Controller
{
    public function apply(Pet $pet, Request $request, HuellarPetPatchService $patchService): JsonResponse
    {
        $this->authorize('system');

        $validated = $request->validate([
            'patch' => ['required', 'string'],
        ]);

        $admin = $request->user();

        try {
            $result = $patchService->applyPatch($pet, $validated['patch']);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'msg' => $exception->getMessage(),
            ], 422);
        }

        activity()
            ->causedBy($admin)
            ->performedOn($pet)
            ->withProperties([
                'type' => 'info',
                'patch' => $validated['patch'],
                'result' => $result['status'],
            ])
            ->log('Aplicó parche de Huellar');

        Log::info("Admin #{$admin->id} applied Huellar patch '{$validated['patch']}' to pet #{$pet->id} with status {$result['status']}");

        $httpStatus = $result['status'] === 'applied' ? 200 : 202;

        return response()->json([
            'status' => $result['status'],
            'msg' => $result['msg'],
        ], $httpStatus);
    }
}
