<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MobileApp\CloseAppCaseRequest;
use App\Http\Requests\MobileApp\HeartbeatAppCaseRequest;
use App\Http\Requests\MobileApp\StoreAppCaseRequest;
use App\Http\Requests\MobileApp\VerifyAppCaseRequest;
use App\Models\AppCaseSubmission;
use App\Services\MobileApp\AppCaseClosing;
use App\Services\MobileApp\AppCaseHeartbeat;
use App\Services\MobileApp\AppCaseSubmissions;
use App\Settings\MobileAppSettings;
use Illuminate\Http\JsonResponse;

/**
 * The phone app (mm-mobile) sending a lost or found case to the site:
 * whether it may, the case itself, the e-mail code, its status, the weekly
 * heartbeat and the close. The token the app gets on sending is the only way back to it.
 */
class AppCaseController extends Controller
{
    public function __construct(private AppCaseSubmissions $submissions) {}

    public function config(MobileAppSettings $settings): JsonResponse
    {
        return response()->json([
            'accepting' => $settings->acceptSubmissions,
            'relay' => $settings->relayKnocks,
            'sightings' => $settings->acceptSightings,
            'reports' => $settings->acceptReports,
            'carries' => $settings->acceptCarries,
            'stats' => $settings->acceptStats, // daily usage reports (mm-mobile docs/stats.md)
            'stats_salt' => ['id' => $settings->statsSaltId, 's' => $settings->statsSalt],
            'account' => $settings->accountLink,
            'review' => $settings->reviewSightings, // anonymous sightings wait for a moderator
            'review_hours' => $settings->sightingReviewHours, // then approved by themselves; 0: never
            'staff' => $settings->accountLink, // the name app builds before the account link read
            'terms_url' => route('terms'),
            'privacy_url' => route('privacy'),
        ]);
    }

    public function store(StoreAppCaseRequest $request): JsonResponse
    {
        ['token' => $token, 'submission' => $submission] = $this->submissions->submit($request);

        return response()->json([
            'token' => $token,
            ...$this->submissions->status($submission),
        ], 201);
    }

    public function show(string $token): JsonResponse
    {
        return response()->json($this->submissions->status($this->find($token)));
    }

    public function verify(VerifyAppCaseRequest $request, string $token): JsonResponse
    {
        $submission = $this->find($token);

        $this->submissions->verifyCode($submission, (string) $request->validated('code'), $request);

        return response()->json($this->submissions->status($submission->refresh()));
    }

    public function resend(string $token): JsonResponse
    {
        $submission = $this->find($token);

        $this->submissions->resend($submission);

        return response()->json($this->submissions->status($submission->refresh()));
    }

    public function close(CloseAppCaseRequest $request, AppCaseClosing $closing, string $token): JsonResponse
    {
        $submission = $request->submission();

        abort_if($submission === null, 404);

        $closing->close($submission, (string) $request->validated('status'));

        return response()->json($this->submissions->status($submission->refresh()));
    }

    public function heartbeat(HeartbeatAppCaseRequest $request, AppCaseHeartbeat $heartbeat, string $token): JsonResponse
    {
        $submission = $request->submission();

        abort_if($submission === null, 404);

        $heartbeat->beat($submission);

        return response()->json($this->submissions->status($submission->refresh()));
    }

    private function find(string $token): AppCaseSubmission
    {
        $submission = AppCaseSubmission::findByToken($token);

        abort_if($submission === null, 404);

        return $submission;
    }
}
