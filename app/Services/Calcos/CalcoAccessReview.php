<?php

namespace App\Services\Calcos;

use App\Actions\Calcos\RevokeCalcoPackage;
use App\Enums\CalcoAccessRequestStatus;
use App\Mail\CalcoAccessApproved;
use App\Mail\CalcoAccessRejected;
use App\Models\CalcoAccessBlock;
use App\Models\CalcoAccessRequest;
use App\Models\CalcoPackage;
use App\Models\User;
use App\Notifications\CalcoAccessRequestedTelegram;
use App\Services\Mail\OutboundMail;
use App\Services\Reputation\ReputationGate;
use App\Settings\CalcoSettings;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Everything that moves a calco access request: sending it, approving it for
 * some models, rejecting it, and keeping an account away for good. Each step
 * is logged against the request, and the person hears about the decision by
 * email.
 */
class CalcoAccessReview
{
    /**
     * Note left on requests approved without review because the account has
     * confirmed collaboration (silver or gold paw).
     */
    public const AUTO_APPROVAL_NOTE = 'Aprobado automáticamente: la cuenta tiene colaboración confirmada.';

    public function __construct(
        private CalcoAccess $access,
        private CalcoSettings $settings,
        private RevokeCalcoPackage $revokePackage,
        private ReputationGate $reputation,
    ) {}

    /**
     * @param  array{quantity: int, city: string, province: string, placements: array<int, string>, print_shop: ?string, reason: string}  $details
     * @param  array<int, int>  $modelIds
     *
     * @throws DomainException when the person can't send a request now
     */
    public function submit(User $user, array $details, array $modelIds): CalcoAccessRequest
    {
        if (! $this->access->canRequest($user)) {
            throw new DomainException('No podés enviar un pedido en este momento.');
        }

        $request = DB::transaction(function () use ($user, $details, $modelIds): CalcoAccessRequest {
            $request = $user->calcoAccessRequests()->create([...$details, 'status' => CalcoAccessRequestStatus::Pending]);
            $request->models()->attach(collect($modelIds)->mapWithKeys(fn (int $id): array => [$id => ['requested' => true]])->all());

            return $request;
        });

        activity()
            ->causedBy($user)
            ->performedOn($request)
            ->withProperties(['type' => 'info'])
            ->log('pidió acceso a los archivos de calcos');

        $this->announce($request);

        if ($this->reputation->autoApprovesCalcos($user)) {
            $this->approve($request, $user, $modelIds, self::AUTO_APPROVAL_NOTE);
        }

        return $request->refresh();
    }

    /**
     * @param  array<int, int>  $modelIds  every model the approval covers, asked for or not
     *
     * @throws DomainException when the request was already reviewed
     */
    public function approve(CalcoAccessRequest $request, User $reviewer, array $modelIds, ?string $note = null): void
    {
        $this->ensurePending($request);

        DB::transaction(function () use ($request, $reviewer, $modelIds, $note): void {
            $requestedIds = $request->requestedModels()->pluck('calco_models.id')->all();
            $request->models()->sync(collect([...$requestedIds, ...$modelIds])->unique()->mapWithKeys(fn (int $id): array => [$id => [
                'requested' => in_array($id, $requestedIds, true),
                'approved' => in_array($id, $modelIds, true),
            ]])->all());

            $request->update([
                'status' => CalcoAccessRequestStatus::Approved,
                'review_note' => $note,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'approved_until' => now()->addDays($this->settings->approvalDays),
            ]);
        });

        activity()
            ->causedBy($reviewer)
            ->performedOn($request)
            ->withProperties(['type' => 'info', 'models' => $modelIds])
            ->log('aprobó el acceso a los archivos de calcos');

        OutboundMail::send(new CalcoAccessApproved($request->fresh(['user', 'approvedModels'])), $request->user->email);
    }

    /**
     * @throws DomainException when the request was already reviewed
     */
    public function reject(CalcoAccessRequest $request, User $reviewer, string $note): void
    {
        $this->ensurePending($request);

        $request->update([
            'status' => CalcoAccessRequestStatus::Rejected,
            'review_note' => $note,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        activity()
            ->causedBy($reviewer)
            ->performedOn($request)
            ->withProperties(['type' => 'info'])
            ->log('rechazó el acceso a los archivos de calcos');

        OutboundMail::send(new CalcoAccessRejected($request->fresh('user')), $request->user->email);
    }

    /**
     * Keeps the account away from the print files. Requests waiting for
     * review are closed quietly and packages still on disk are revoked;
     * telling the person is left to staff.
     */
    public function block(User $user, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($user, $reviewer, $reason): void {
            CalcoAccessBlock::query()->updateOrCreate(['user_id' => $user->id], ['reason' => $reason, 'blocked_by' => $reviewer->id]);

            $user->calcoAccessRequests()->pending()->update([
                'status' => CalcoAccessRequestStatus::Rejected,
                'review_note' => 'Cuenta bloqueada para los archivos de calcos.',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
        });

        CalcoPackage::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->whereNull('purged_at')
            ->each(fn (CalcoPackage $package) => $this->revokePackage->handle($package, $reviewer, 'Cuenta bloqueada: '.$reason));

        activity()
            ->causedBy($reviewer)
            ->performedOn($user)
            ->withProperties(['type' => 'warning', 'reason' => $reason])
            ->log('bloqueó la cuenta para los archivos de calcos');
    }

    public function unblock(User $user, User $reviewer): void
    {
        $user->calcoAccessBlock()->delete();

        activity()
            ->causedBy($reviewer)
            ->performedOn($user)
            ->withProperties(['type' => 'info'])
            ->log('desbloqueó la cuenta para los archivos de calcos');
    }

    private function ensurePending(CalcoAccessRequest $request): void
    {
        if ($request->status !== CalcoAccessRequestStatus::Pending) {
            throw new DomainException('Este pedido ya fue revisado.');
        }
    }

    private function announce(CalcoAccessRequest $request): void
    {
        $chatId = config('services.telegram-bot-api.business_chat_id')
            ?: config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)->notify(new CalcoAccessRequestedTelegram($request));
        } catch (Throwable $e) {
            Log::error('Failed to announce a calco access request.', [
                'calco_access_request_id' => $request->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
