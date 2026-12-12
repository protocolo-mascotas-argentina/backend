<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveSocialGroupCandidateRequest;
use App\Http\Requests\Admin\DiscoverSocialGroupsRequest;
use App\Jobs\DiscoverSocialGroupsJob;
use App\Models\Pet;
use App\Models\SocialGroupCandidate;
use App\Models\SocialGroupSearch;
use App\Services\SocialGroups\ApproveSocialGroupCandidate;
use App\Services\SocialGroups\PetSearchScopeResolver;
use App\Utils\Enums\SocialGroupCandidateStatus;
use App\Utils\Enums\SocialGroupSearchStatus;
use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Review queue for the groups the AI discovery surfaced. Rejected and skipped
 * candidates stay on file so the same url is never proposed twice.
 */
class SocialGroupCandidateController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'can:manage social groups']);
        $this->middleware('can:discover social groups')->only(['discover', 'caseScope']);
    }

    public function index(Request $request): View
    {
        $status = SocialGroupCandidateStatus::tryFrom((string) $request->query('status'))
            ?? SocialGroupCandidateStatus::PENDING;

        $candidates = SocialGroupCandidate::query()
            ->with(['reviewer', 'socialGroup'])
            ->where('status', $status->value)
            ->orderByDesc('confidence')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.social-groups.candidates', [
            'candidates' => $candidates,
            'status' => $status,
            'statuses' => SocialGroupCandidateStatus::cases(),
            'counts' => $this->countsByStatus(),
            'platforms' => SocialPlatform::cases(),
            'speciesOptions' => Species::cases(),
            'canDiscover' => $request->user()->can('discover social groups'),
            'states' => array_keys(config('biz.geo.states')),
            'searches' => SocialGroupSearch::query()
                ->with(['triggerer', 'pet'])
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }

    /**
     * Area and species of a case (MMN), so the operator can prefill the search
     * form from an existing post instead of typing the zone by hand.
     */
    public function caseScope(Pet $pet, PetSearchScopeResolver $resolver): JsonResponse
    {
        $scope = $resolver->forPet($pet);

        if ($scope === null) {
            return response()->json([
                'message' => 'El caso no tiene una ubicación cargada.',
            ], 422);
        }

        return response()->json([
            'mmn' => $pet->id,
            'pet_name' => $pet->name,
            'state' => $scope->state,
            'city' => $scope->city,
            'neighborhood' => $scope->neighborhood,
            'species' => $scope->species?->value,
            'label' => $scope->label(),
        ]);
    }

    public function discover(DiscoverSocialGroupsRequest $request): RedirectResponse
    {
        $scope = $request->scope();

        $search = SocialGroupSearch::create([
            'state' => $scope->state,
            'city' => $scope->city,
            'neighborhood' => $scope->neighborhood,
            'species' => $scope->species,
            'instructions' => $scope->instructions,
            'pet_id' => $request->input('mmn'),
            'status' => SocialGroupSearchStatus::QUEUED,
            'triggered_by' => $request->user()->id,
        ]);

        DiscoverSocialGroupsJob::dispatch($search);

        activity()
            ->performedOn($search)
            ->causedBy($request->user())
            ->withProperties(['area' => $scope->label()])
            ->log('encoló una búsqueda de grupos comunitarios con IA');

        return back()->with('success', "Búsqueda de {$scope->label()} encolada. Los grupos nuevos aparecen acá cuando termine.");
    }

    public function approve(
        ApproveSocialGroupCandidateRequest $request,
        SocialGroupCandidate $candidate,
        ApproveSocialGroupCandidate $approver,
    ): RedirectResponse|JsonResponse {
        if (! $candidate->isPending()) {
            return $this->alreadyReviewed($request);
        }

        $approver->handle($candidate, array_filter(
            $request->validated(),
            static fn (mixed $value): bool => $value !== null && $value !== '',
        ), $request->user());

        return $this->reviewed($request, $candidate->refresh(), 'Grupo aprobado y agregado al directorio.');
    }

    public function reject(Request $request, SocialGroupCandidate $candidate): RedirectResponse|JsonResponse
    {
        return $this->resolve($request, $candidate, SocialGroupCandidateStatus::REJECTED, 'Candidato rechazado. No volverá a aparecer.');
    }

    public function skip(Request $request, SocialGroupCandidate $candidate): RedirectResponse|JsonResponse
    {
        return $this->resolve($request, $candidate, SocialGroupCandidateStatus::SKIPPED, 'Candidato descartado. No volverá a aparecer.');
    }

    private function resolve(
        Request $request,
        SocialGroupCandidate $candidate,
        SocialGroupCandidateStatus $status,
        string $message,
    ): RedirectResponse|JsonResponse {
        if (! $candidate->isPending()) {
            return $this->alreadyReviewed($request);
        }

        $candidate->update([
            'status' => $status,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return $this->reviewed($request, $candidate, $message);
    }

    /**
     * The review actions run over fetch from the queue screen, so they answer
     * with the new counters instead of a full page reload.
     */
    private function reviewed(Request $request, SocialGroupCandidate $candidate, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'candidate_id' => $candidate->id,
                'status' => $candidate->status->value,
                'counts' => $this->countsByStatus(),
            ]);
        }

        return back()->with('success', $message);
    }

    private function alreadyReviewed(Request $request): RedirectResponse|JsonResponse
    {
        $message = 'Ese candidato ya fue revisado.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'counts' => $this->countsByStatus(),
            ], 409);
        }

        return back()->with('error', $message);
    }

    /**
     * @return array<string, int>
     */
    private function countsByStatus(): array
    {
        return SocialGroupCandidate::query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(static fn (mixed $total): int => (int) $total)
            ->all();
    }
}
