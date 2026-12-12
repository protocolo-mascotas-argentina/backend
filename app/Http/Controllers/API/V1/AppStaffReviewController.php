<?php

namespace App\Http\Controllers\API\V1;

use App\Enums\AppReportReason;
use App\Http\Controllers\Controller;
use App\Models\AppStaffKey;
use App\Models\QuickSightseeing;
use App\Services\MobileApp\AppSightingReview;
use App\Services\MobileApp\AppStaff;
use App\Services\MobileApp\AppStaffQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

/**
 * The app's Revisión screen for linked staff phones: the pending app
 * sightings, and approving or rejecting one. Signed with the staff key:
 * "staff-queue" over the page, "staff-act" over the sighting id, the
 * verdict and the reason ("" when approving). Online only, nothing queued:
 * a sighting someone else settled first answers 409 with how and by whom.
 */
class AppStaffReviewController extends Controller
{
    private const array SIGNED = [
        'au' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/'],
        't' => ['required', 'integer'],
        'sig' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
    ];

    public function __construct(private AppStaff $staff) {}

    public function queue(Request $request, AppStaffQueue $queue): JsonResponse
    {
        $data = $request->validate(self::SIGNED + ['page' => ['required', 'integer', 'min:1', 'max:1000']]);

        $key = $this->authenticate('staff-queue', $data, [(string) $data['page']]);

        return $key instanceof JsonResponse ? $key : response()->json($queue->page((int) $data['page']));
    }

    public function act(Request $request, AppSightingReview $review): JsonResponse
    {
        $data = $request->validate(self::SIGNED + [
            'id' => ['required', 'integer', 'min:1'],
            'verdict' => ['required', 'in:approve,reject'],
            'reason' => ['required_if:verdict,reject', 'nullable', new Enum(AppReportReason::class)],
        ]);

        $reason = $data['verdict'] === 'reject' ? (string) $data['reason'] : '';
        $key = $this->authenticate('staff-act', $data, [(string) $data['id'], $data['verdict'], $reason]);

        if ($key instanceof JsonResponse) {
            return $key;
        }

        $sighting = QuickSightseeing::query()->whereNotNull('review_status')->find($data['id']);

        if ($sighting === null) {
            return response()->json(['message' => 'Ese avistaje no está en revisión.'], 404);
        }

        $done = $data['verdict'] === 'approve'
            ? $review->approve($sighting, $key->user)
            : $review->reject($sighting, $key->user, AppReportReason::from($reason));

        if (! $done) {
            $sighting->loadMissing('reviewedByUser');

            return response()->json([
                'message' => 'Ya estaba revisado.',
                'status' => $sighting->review_status?->value,
                'by' => $sighting->reviewedByUser?->name,
                'at' => $sighting->reviewed_at?->toIso8601String(),
            ], 409);
        }

        return response()->json(['status' => $sighting->review_status?->value]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     */
    private function authenticate(string $action, array $data, array $fields): AppStaffKey|JsonResponse
    {
        if (! $this->staff->enabled()) {
            return response()->json(['message' => 'Las herramientas del equipo están apagadas en misionmascota.org.'], 503);
        }

        ['key' => $key, 'status' => $status] = $this->staff->authenticate($action, $data['au'], (int) $data['t'], $data['sig'], $fields);

        return $key ?? response()->json(['message' => match ($status) {
            401 => 'Este teléfono no está vinculado a ninguna cuenta.',
            403 => 'Tu cuenta ya no es del equipo de misionmascota.org.',
            default => 'Firma inválida o vencida.',
        }], $status);
    }
}
