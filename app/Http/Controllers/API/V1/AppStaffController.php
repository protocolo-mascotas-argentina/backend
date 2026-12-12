<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppStaff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A phone linking its key to the account that showed a code (any account,
 * not only staff), asking whether it is still linked, and unlinking itself. Every request is signed
 * with the staff key (AppCaseSignature, actions "staff-link" over the code
 * and the device name, "staff-me" and "staff-unlink" with no fields).
 */
class AppStaffController extends Controller
{
    private const array SIGNED = [
        'au' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/'],
        't' => ['required', 'integer'],
        'sig' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
    ];

    public function __construct(private AppStaff $staff) {}

    public function link(Request $request, AppCaseSignature $signature): JsonResponse
    {
        if (! $this->staff->enabled()) {
            return response()->json(['message' => 'Por ahora no se pueden vincular teléfonos del equipo.'], 503);
        }

        $data = $request->validate(self::SIGNED + [
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'min:1', 'max:40'],
        ]);

        $code = AppStaff::normalizeCode($data['code']);
        $name = trim($data['name']);

        if (! $signature->verify('staff-link', $data['au'], (int) $data['t'], $data['sig'], [$code, $name])) {
            return response()->json(['message' => 'Firma inválida o vencida.'], 422);
        }

        $key = $this->staff->link($code, $data['au'], $name);

        return response()->json($this->staff->describe($key), 201);
    }

    public function me(Request $request): JsonResponse
    {
        $data = $request->validate(self::SIGNED);
        ['key' => $key, 'status' => $status] = $this->staff->authenticate('staff-me', $data['au'], (int) $data['t'], $data['sig'], staffOnly: false);

        return $key === null ? $this->refused($status) : response()->json($this->staff->describe($key));
    }

    public function unlink(Request $request): JsonResponse
    {
        $data = $request->validate(self::SIGNED);
        ['key' => $key, 'status' => $status] = $this->staff->authenticate('staff-unlink', $data['au'], (int) $data['t'], $data['sig'], staffOnly: false);

        if ($key === null) {
            return $this->refused($status);
        }

        $this->staff->unlink($key);

        return response()->json(['status' => 'unlinked']);
    }

    private function refused(int $status): JsonResponse
    {
        return response()->json(['message' => match ($status) {
            401 => 'Este teléfono no está vinculado a ninguna cuenta.',
            default => 'Firma inválida o vencida.',
        }], $status);
    }
}
