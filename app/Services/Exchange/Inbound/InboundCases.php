<?php

namespace App\Services\Exchange\Inbound;

use App\Actions\DeletePetPost;
use App\Enums\ExchangeInboundStatus;
use App\Jobs\Exchange\ProcessInboundCaseJob;
use App\Models\ExchangeInboundCase;
use App\Models\ExchangePartner;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\ExchangeInboundBacklogTelegram;
use App\Settings\ExchangeSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Every rule about found cases partners push to us: receiving a push (one row
 * per partner case, pushing again updates it), processing it (photos,
 * duplicate check, publish or hold), moderating, withdrawing, hiding a revoked
 * partner's cases and the status we report back.
 */
class InboundCases
{
    public function __construct(
        private InboundPhotoFetcher $photos,
        private InboundDuplicateFinder $duplicates,
        private InboundCasePublisher $publisher,
        private ExchangeSettings $settings,
        private DeletePetPost $deletePetPost,
    ) {}

    /**
     * Takes a validated push. Returns null when the case was rejected before:
     * pushing it again doesn't reopen it.
     *
     * @param  array<string, mixed>  $document
     */
    public function receive(ExchangePartner $partner, array $document): ?ExchangeInboundCase
    {
        $origin = $document[InboundCaseValidator::CASE_KEY]['origin'];

        $inbound = DB::transaction(function () use ($partner, $document, $origin): ?ExchangeInboundCase {
            $inbound = ExchangeInboundCase::query()
                ->where('exchange_partner_id', $partner->id)
                ->where('origin_id', $origin['id'])
                ->lockForUpdate()
                ->first();

            if ($inbound?->status === ExchangeInboundStatus::Rejected) {
                return null;
            }

            $inbound ??= new ExchangeInboundCase(['exchange_partner_id' => $partner->id, 'origin_id' => $origin['id'], 'pushes' => 0]);

            $reopens = ! $inbound->exists || in_array($inbound->status, [ExchangeInboundStatus::Withdrawn, ExchangeInboundStatus::Failed], true);

            $inbound->fill([
                'origin_url' => $origin['url'],
                'document' => $document,
                'pushes' => $inbound->pushes + 1,
                'last_pushed_at' => now(),
                'event_id' => $inbound->event_id ?? date('Ymd').'-MP-'.Str::random(20),
            ]);

            if ($reopens) {
                $inbound->status = ExchangeInboundStatus::Received;
                $inbound->reason = null;
            }

            $inbound->save();
            $inbound->payloads()->create(['document' => $document]);

            return $inbound;
        });

        if ($inbound !== null) {
            ProcessInboundCaseJob::dispatch($inbound->id);
        }

        return $inbound;
    }

    /**
     * Fetches the photos, flags a likely duplicate and then publishes, holds
     * for review, or updates the live post.
     */
    public function process(ExchangeInboundCase $inbound): void
    {
        if (in_array($inbound->status, [ExchangeInboundStatus::Withdrawn, ExchangeInboundStatus::Rejected], true)) {
            return;
        }

        $fingerprint = hash('sha256', (string) json_encode($inbound->photoUrls()));
        $photosChanged = $fingerprint !== $inbound->photos_fingerprint;

        if ($photosChanged) {
            if ($this->photos->fetch($inbound->photoUrls(), (string) $inbound->event_id) === 0) {
                $this->fail($inbound, 'No se pudo descargar ninguna foto: tienen que ser imágenes públicas por https.');

                return;
            }

            $inbound->photos_fingerprint = $fingerprint;
        }

        $inbound->duplicate_of_id = $this->duplicates->find($inbound)?->id;
        $inbound->save();

        try {
            if ($inbound->foundPet !== null) {
                $this->publisher->update($inbound, $photosChanged);

                return;
            }

            if ($inbound->partner->auto_publish && $inbound->duplicate_of_id === null && $inbound->status === ExchangeInboundStatus::Received) {
                $this->publish($inbound);

                return;
            }
        } catch (Throwable $e) {
            Log::error("MEIDAM inbound {$inbound->reference()} failed: {$e->getMessage()}");
            $this->fail($inbound, 'No se pudo procesar el caso. Lo estamos revisando.');

            return;
        }

        $this->hold($inbound);
    }

    public function approve(ExchangeInboundCase $inbound, User $moderator): void
    {
        $this->publish($inbound, $moderator);

        activity('meidam')->causedBy($moderator)->performedOn($inbound)->log('aprobó un caso de una plataforma aliada');
    }

    public function reject(ExchangeInboundCase $inbound, User $moderator, string $reason): void
    {
        $this->deletePost($inbound);

        $inbound->update([
            'status' => ExchangeInboundStatus::Rejected,
            'reason' => $reason,
            'reviewed_at' => now(),
            'reviewed_by' => $moderator->id,
        ]);

        activity('meidam')->causedBy($moderator)->performedOn($inbound)->withProperties(['reason' => $reason])->log('rechazó un caso de una plataforma aliada');
    }

    /**
     * The partner took the case back: our copy is deleted for good at once,
     * as the protocol asks of every copy. Pushing it again publishes anew.
     */
    public function withdraw(ExchangeInboundCase $inbound): void
    {
        $this->deletePost($inbound);

        $inbound->update(['status' => ExchangeInboundStatus::Withdrawn, 'reason' => null, 'hidden_at' => null, 'hidden_from_status' => null]);
    }

    /**
     * Revoking a partner takes its live cases off the wall, search and
     * matching by closing them, keeping what they were so staff can bring
     * them back.
     */
    public function hideAllFor(ExchangePartner $partner): int
    {
        $hidden = 0;

        $partner->inboundCases()->whereNull('hidden_at')->whereNotNull('found_pet_id')->with('foundPet')->each(function (ExchangeInboundCase $inbound) use (&$hidden): void {
            $post = $inbound->foundPet;

            $inbound->update(['hidden_at' => now(), 'hidden_from_status' => $post->status]);
            $post->update(['status' => PostStatus::DESISTED->value]);
            $hidden++;
        });

        return $hidden;
    }

    public function restore(ExchangeInboundCase $inbound, User $moderator): void
    {
        $inbound->foundPet?->update(['status' => $inbound->hidden_from_status ?? PostStatus::ACTIVE->value]);
        $inbound->update(['hidden_at' => null, 'hidden_from_status' => null]);

        activity('meidam')->causedBy($moderator)->performedOn($inbound)->log('volvió a mostrar un caso de una plataforma aliada');
    }

    /**
     * What GET /cases/inbound/{id} reports, as MEIDAM-AR Intercambio defines it.
     *
     * @return array<string, mixed>
     */
    public function status(ExchangeInboundCase $inbound): array
    {
        $status = $inbound->hidden_at !== null ? ExchangeInboundStatus::Withdrawn : $inbound->status;
        $pet = $inbound->foundPet?->petable;

        return array_filter([
            'id' => $inbound->reference(),
            'origin' => $inbound->origin(),
            'status' => $status->value,
            'reason' => in_array($status, [ExchangeInboundStatus::Rejected, ExchangeInboundStatus::Failed], true) ? $inbound->reason : null,
            'url' => $status === ExchangeInboundStatus::Published && $pet !== null ? route('pet.profile', $pet) : null,
            'updated_at' => $inbound->updated_at?->toIso8601String(),
        ], fn (mixed $value): bool => $value !== null);
    }

    private function publish(ExchangeInboundCase $inbound, ?User $moderator = null): void
    {
        $post = $this->publisher->publish($inbound);

        $inbound->update([
            'status' => ExchangeInboundStatus::Published,
            'found_pet_id' => $post->id,
            'reason' => null,
            'reviewed_at' => $moderator ? now() : $inbound->reviewed_at,
            'reviewed_by' => $moderator !== null ? $moderator->id : $inbound->reviewed_by,
        ]);
    }

    private function deletePost(ExchangeInboundCase $inbound): void
    {
        $pet = $inbound->foundPet?->petable;

        if ($pet instanceof Pet) {
            $this->deletePetPost->execute($pet);
        }

        $inbound->found_pet_id = null;
        $inbound->unsetRelation('foundPet');
    }

    private function hold(ExchangeInboundCase $inbound): void
    {
        if ($inbound->status === ExchangeInboundStatus::Held) {
            return;
        }

        $inbound->update(['status' => ExchangeInboundStatus::Held]);

        $this->alertBacklog();
    }

    private function fail(ExchangeInboundCase $inbound, string $reason): void
    {
        if ($inbound->foundPet !== null) {
            return;
        }

        $inbound->update(['status' => ExchangeInboundStatus::Failed, 'reason' => $reason]);
    }

    /**
     * Rings Telegram when the held queue reaches the threshold, at most once
     * every six hours.
     */
    private function alertBacklog(): void
    {
        $held = ExchangeInboundCase::query()->where('status', ExchangeInboundStatus::Held)->count();
        $chatId = config('services.telegram-bot-api.business_chat_id') ?: config('services.telegram-bot-api.chat_id');

        if ($held < $this->settings->backlogAlert || ! $chatId || ! Cache::add('meidam:inbound:backlog-alert', true, now()->addHours(6))) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)->notify(new ExchangeInboundBacklogTelegram($held, route('admin.exchange-partners.index').'#recibidos'));
        } catch (Throwable $e) {
            Log::error('Failed to announce the partner case backlog.', ['error' => $e->getMessage()]);
        }
    }
}
