<?php

namespace App\Services\AccountDeletion;

use App\Ads\Models\Click;
use App\Models\Contact;
use App\Models\PageHit;
use App\Models\PetCredentialReveal;
use App\Models\User;
use App\Services\Family\PostFamily;
use App\Services\Newsletter\NewsletterSubscriptionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class DeleteAccountService
{
    /**
     * @return array{user_id:int,deleted_email:string,deleted_name:string,reason:string,outcome:'deleted'|'anonymized',contacts_anonymized:int,lost_pets_detached:int,found_pets_detached:int,seen_pets_detached:int,posts_handed_over:int,traces_purged:int}
     */
    public function execute(User $user, string $reason): array
    {
        $snapshot = [
            'user_id' => $user->id,
            'deleted_email' => $user->email,
            'deleted_name' => $user->name,
            'reason' => $reason,
        ];

        app(NewsletterSubscriptionService::class)->purgeSubscriber($user);

        $handedOver = app(PostFamily::class)->handOverOnAccountDeletion($user);

        $lostDetached = $user->lostPets()->update(['user_id' => null]);
        $foundDetached = $user->foundPets()->update(['user_id' => null]);
        $seenDetached = $user->seenPets()->update(['user_id' => null]);

        $contactsAnonymized = $this->anonymizeContacts($user);
        $tracesPurged = $this->purgeTechnicalTraces($user);

        $outcome = $this->deleteOrAnonymizeUser($user);

        return array_merge($snapshot, [
            'outcome' => $outcome,
            'contacts_anonymized' => $contactsAnonymized,
            'lost_pets_detached' => $lostDetached,
            'found_pets_detached' => $foundDetached,
            'seen_pets_detached' => $seenDetached,
            'posts_handed_over' => $handedOver,
            'traces_purged' => $tracesPurged,
        ]);
    }

    /**
     * Drop the technical traces that only ever pointed at this person.
     *
     * Page hits and ad clicks are visit logs carrying an IP; nothing depends on
     * them once the account is gone. Credential reveals are not deleted — the
     * message a finder left belongs to the pet's case, not to the account — so
     * only the link back to this user is cut.
     */
    private function purgeTechnicalTraces(User $user): int
    {
        $purged = PageHit::query()->where('user_id', $user->id)->delete();
        $purged += Click::query()->where('user_id', $user->id)->delete();

        PetCredentialReveal::query()->where('user_id', $user->id)->update(['user_id' => null]);

        return $purged;
    }

    private function anonymizeContacts(User $user): int
    {
        $count = 0;

        Contact::query()
            ->where('user_id', $user->id)
            ->chunkById(100, function ($contacts) use (&$count): void {
                foreach ($contacts as $contact) {
                    /** @var Contact $contact */
                    $contact->forceFill([
                        'firstname' => 'Cuenta',
                        'lastname' => 'eliminada',
                        'birthdate' => null,
                        'nin' => null,
                        'job' => null,
                        'notes' => null,
                        'email' => null,
                        'mobile' => null,
                        'user_id' => null,
                    ])->save();
                    $count++;
                }
            });

        return $count;
    }

    /**
     * @return 'deleted'|'anonymized'
     */
    private function deleteOrAnonymizeUser(User $user): string
    {
        try {
            $user->delete();

            return 'deleted';
        } catch (QueryException $e) {
            Log::warning('Account hard delete blocked, falling back to anonymize.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Account hard delete failed, falling back to anonymize.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        $this->anonymizeUser($user);

        return 'anonymized';
    }

    private function anonymizeUser(User $user): void
    {
        $suffix = Str::lower(Str::random(8));

        $user->forceFill([
            'username' => "deleted_{$user->id}_{$suffix}",
            'name' => 'Cuenta eliminada',
            'email' => "deleted-{$user->id}@misionmascota.local",
            'password' => Hash::make(Str::random(64)),
            'google_id' => null,
            'facebook_id' => null,
            'avatar' => null,
            'email_verified_at' => null,
            'remember_token' => null,
            'lat' => null,
            'lng' => null,
            'radius' => null,
            'anonymized_at' => now(),
        ])->save();
    }
}
