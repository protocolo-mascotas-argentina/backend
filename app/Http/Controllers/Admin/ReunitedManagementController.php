<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Services\Process\ProcessReunitedPet;
use App\Utils\Enums\FormType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class ReunitedManagementController extends Controller
{
    public function index(): View
    {
        $this->authorize('view reunited');

        $formSubmissions = FormSubmission::query()
            ->where('type', FormType::REUNITED_PET->value)
            ->whereNull('reportable_id')
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->simplePaginate(50);

        return view('admin.reunited.index', [
            'formSubmissions' => $formSubmissions,
            'pendingCount' => FormSubmission::query()
                ->where('type', FormType::REUNITED_PET->value)
                ->whereNull('reportable_id')
                ->count(),
            'acceptedCount' => FormSubmission::query()
                ->where('type', FormType::REUNITED_PET->value)
                ->whereNotNull('reportable_id')
                ->count(),
        ]);
    }

    public function process(FormSubmission $formSubmission, ProcessReunitedPet $processReunitedPet): JsonResponse
    {
        $this->authorize('accept reunited');

        if ($formSubmission->type !== FormType::REUNITED_PET->value) {
            return response()->json(['success' => false, 'msg' => 'No es un formulario de mascota reencontrada'], 422);
        }

        if (! is_null($formSubmission->reportable_id)) {
            return response()->json(['success' => false, 'msg' => 'Ya fue procesado'], 422);
        }

        $story = trim((string) $formSubmission->fromPayload('story'));

        if ($story === '') {
            return response()->json(['success' => false, 'msg' => 'Falta el relato de reencuentro'], 422);
        }

        $user = auth()->user();

        if (is_null($formSubmission->user_id)) {
            $formSubmission->user_id = $user->id;
            $formSubmission->save();
        }

        $processReunitedPet->execute($formSubmission);

        if (is_null($formSubmission->refresh()->reportable_id)) {
            return response()->json(['success' => false, 'msg' => 'No se pudo procesar el formulario, revisá el registro de errores'], 422);
        }

        activity()
            ->causedBy($user)
            ->performedOn($formSubmission)
            ->withProperties(['type' => 'info'])
            ->log('aceptó formulario de reencuentro de mascota');

        return response()->json(['success' => true]);
    }
}
