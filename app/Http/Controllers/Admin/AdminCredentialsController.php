<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessFormSubmissionJob;
use App\Models\FormSubmission;
use App\Models\PetCredential;
use App\Services\Credential\CredentialIssuer;
use App\Utils\Enums\CredentialExposure;
use App\Utils\Enums\CredentialPlan;
use App\Utils\Enums\CredentialStatus;
use App\Utils\Enums\FormType;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The operator's side of the IDM: what is in force, what expires soon, the
 * corrections families asked for, and submissions that never became a card.
 */
class AdminCredentialsController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('manage posts');

        $query = PetCredential::query()->with(['petable', 'contact', 'user']);

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('pet_name', 'like', "%{$search}%")
                    ->orWhere('token', $search)
                    ->orWhere('microchip_id', $search);

                if ($id = PetCredential::parseReference($search)) {
                    $q->orWhere('id', $id);
                }
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('plan')) {
            $query->where('plan', $request->input('plan'));
        }

        if ($request->boolean('expiring')) {
            $query->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), now()->addDays(30)]);
        }

        return view('admin.credentials.index', [
            'credentials' => $query->latest('id')->paginate(25)->withQueryString(),
            'statuses' => CredentialStatus::cases(),
            'plans' => CredentialPlan::cases(),
            'stats' => $this->stats(),
            'pendingSubmissions' => $this->pendingSubmissions(),
        ]);
    }

    public function show(PetCredential $petCredential): View
    {
        $this->authorize('manage posts');

        $petCredential->load(['petable', 'contact', 'location', 'user', 'revisions.user', 'reveals']);

        return view('admin.credentials.show', [
            'credential' => $petCredential,
            'exposures' => CredentialExposure::cases(),
            'plans' => CredentialPlan::cases(),
            'identityFields' => CredentialIssuer::IDENTITY_FIELDS,
        ]);
    }

    /**
     * A correction made by the team, for instance our own transcription
     * mistake. The reason is recorded.
     */
    public function correct(PetCredential $petCredential, Request $request, CredentialIssuer $issuer): RedirectResponse
    {
        $this->authorize('manage posts');

        $validated = $request->validate([
            'pet_name' => 'nullable|string|min:3',
            'gender' => 'nullable|in:F,M',
            'microchip_id' => 'nullable|string|max:191',
            'microchip_provider' => 'nullable|string|max:191',
            'reason' => 'required|string|min:5|max:255',
        ], [
            'reason.required' => 'Escribí por qué se corrige: queda en el historial del documento.',
        ]);

        $changes = array_filter(
            array_intersect_key($validated, array_flip(CredentialIssuer::IDENTITY_FIELDS)),
            static fn ($value): bool => $value !== null && $value !== ''
        );

        if ($changes === []) {
            return back()->with('error', 'No cambiaste ningún dato de identidad.');
        }

        $issuer->reissue(
            credential: $petCredential,
            changes: $changes,
            actor: $request->user(),
            reason: $validated['reason'],
        );

        return back()->with('success', 'Corrección aplicada. Quedó registrada la versión anterior.');
    }

    public function updateStatus(PetCredential $petCredential, Request $request): RedirectResponse
    {
        $this->authorize('manage posts');

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $petCredential->forceFill([
            'status' => CredentialStatus::from($validated['status']),
            'expires_at' => $validated['expires_at'] ?? $petCredential->expires_at,
        ])->save();

        activity()
            ->causedBy($request->user())
            ->performedOn($petCredential)
            ->withProperties(['type' => 'warning', 'status' => $validated['status']])
            ->log('cambió el estado de un IDM');

        return back()->with('success', 'Estado actualizado.');
    }

    /**
     * Issue the IDM of a submission that never became a card.
     */
    public function issue(FormSubmission $formSubmission, Request $request): RedirectResponse
    {
        $this->authorize('manage posts');

        abort_unless(in_array($formSubmission->type, [
            FormType::CREDENTIAL_DOG->value,
            FormType::CREDENTIAL_CAT->value,
        ], true), 404);

        abort_unless($formSubmission->reportable_id === null, 409, 'Esta solicitud ya tiene su IDM.');

        ProcessFormSubmissionJob::dispatch($formSubmission)->onQueue('form-processing');

        activity()
            ->causedBy($request->user())
            ->performedOn($formSubmission)
            ->withProperties(['type' => 'info'])
            ->log('emitió un IDM pendiente');

        return back()->with('success', 'IDM en emisión. Aparece en la lista apenas termina de procesarse.');
    }

    /**
     * @return array{active: int, grace: int, expired: int, expiring: int}
     */
    private function stats(): array
    {
        return [
            'active' => PetCredential::query()->where('status', CredentialStatus::Active->value)->count(),
            'grace' => PetCredential::query()->where('status', CredentialStatus::Grace->value)->count(),
            'expired' => PetCredential::query()->where('status', CredentialStatus::Expired->value)->count(),
            'expiring' => PetCredential::query()
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), now()->addDays(30)])
                ->count(),
        ];
    }

    /**
     * Recent IDM forms that never became a card.
     *
     * @return Collection<int, FormSubmission>
     */
    private function pendingSubmissions()
    {
        return FormSubmission::query()
            ->whereIn('type', [FormType::CREDENTIAL_DOG->value, FormType::CREDENTIAL_CAT->value])
            ->whereNull('reportable_id')
            ->where('created_at', '>=', now()->subDays(60))
            ->latest()
            ->limit(25)
            ->get();
    }
}
