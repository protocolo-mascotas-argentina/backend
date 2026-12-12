<?php

namespace App\Services\Credential;

use App\Mail\CredentialIssuedEmail;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\PetCredentialRevision;
use App\Models\User;
use App\Notifications\NewCredentialIssued;
use App\Services\Mail\OutboundMail;
use App\Utils\Enums\CredentialPlan;
use App\Utils\Enums\CredentialStatus;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Extends an IDM's validity or issues a corrected version of a card already
 * in the wild. Both are free.
 */
class CredentialIssuer
{
    /**
     * The fields a family may not change on their own once the card is printed.
     *
     * @var array<int, string>
     */
    public const IDENTITY_FIELDS = [
        'pet_name',
        'gender',
        'species',
        'microchip_id',
        'microchip_provider',
        'microchip_registered_at',
        'tattoo_code',
        'joined_at',
        'acquisition_type',
    ];

    public function renew(PetCredential $credential, CredentialPlan $plan = CredentialPlan::Annual): PetCredential
    {
        $credential->forceFill([
            'plan' => $plan,
            'expires_at' => $credential->renewalStartsAt()->copy()->addYears($plan->years()),
            'status' => CredentialStatus::Active,
            'reminders_sent' => null,
        ])->save();

        activity()
            ->performedOn($credential)
            ->withProperties(['type' => 'info', 'plan' => $plan->value])
            ->log('renovó un IDM');

        $this->announce($credential, new CredentialIssuedEmail($credential, renewal: true), 'renovado');

        return $credential;
    }

    /**
     * Apply a correction to an issued card, keeping the version it replaces.
     *
     * @param  array<string, mixed>  $changes
     */
    public function reissue(
        PetCredential $credential,
        array $changes,
        ?User $actor = null,
        ?string $reason = null,
    ): PetCredential {
        $changes = array_intersect_key($changes, array_flip(self::IDENTITY_FIELDS));

        if ($changes === []) {
            return $credential;
        }

        return DB::transaction(function () use ($credential, $changes, $actor, $reason): PetCredential {
            PetCredentialRevision::create([
                'pet_credential_id' => $credential->id,
                'version' => $credential->version,
                'snapshot' => $credential->only(array_keys($changes)),
                'reason' => $reason,
                'user_id' => $actor?->id,
            ]);

            $credential->forceFill([
                ...$changes,
                'version' => $credential->version + 1,
            ])->save();

            $this->syncPetIdentity($credential, $changes);

            activity()
                ->causedBy($actor)
                ->performedOn($credential)
                ->withProperties(['type' => 'info', 'changes' => array_keys($changes)])
                ->log('reemitió un IDM');

            $this->announce($credential, new CredentialIssuedEmail($credential, reissue: true), 'reemitido');

            return $credential;
        });
    }

    /**
     * The Pet is the authoritative record of the animal, so a corrected name or
     * sex on the card has to reach it too.
     *
     * @param  array<string, mixed>  $changes
     */
    private function syncPetIdentity(PetCredential $credential, array $changes): void
    {
        $pet = $credential->petable;

        if (! $pet instanceof Pet) {
            return;
        }

        $map = array_filter([
            'name' => $changes['pet_name'] ?? null,
            'gender' => $changes['gender'] ?? null,
        ]);

        if ($map !== []) {
            $pet->forceFill($map)->save();
        }
    }

    /**
     * One place for "tell the family, tell the team": the mail goes to the
     * contact on the card, the Telegram line to the staff channel, and neither
     * failure is allowed to undo an issuance that already happened.
     */
    public function announce(PetCredential $credential, CredentialIssuedEmail $mail, string $action): void
    {
        $email = $credential->contact->email;

        if ($email) {
            try {
                OutboundMail::send($mail, $email);
            } catch (Exception $e) {
                logger()->error('Failed sending IDM email: '.$e->getMessage(), ['credential_id' => $credential->id]);
            }
        }

        try {
            $chatId = config('services.telegram-bot-api.chat_id');

            if ($chatId) {
                Notification::route('telegram', $chatId)
                    ->notify(new NewCredentialIssued($credential, $action));
            }
        } catch (Exception $e) {
            logger()->error('Failed sending IDM Telegram: '.$e->getMessage(), ['credential_id' => $credential->id]);
        }
    }
}
