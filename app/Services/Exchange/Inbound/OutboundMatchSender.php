<?php

namespace App\Services\Exchange\Inbound;

use App\Jobs\Exchange\SendOutboundMatchJob;
use App\Models\ExchangeInboundCase;
use App\Models\ExchangeOutboundMatch;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\User;
use App\Services\Exchange\MeidamDocumentBuilder;
use App\Services\QuickSearch\PiiRedactor;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tells a partner that one of our lost cases looks like a found case it pushed
 * to us, on its own POST /matches, once one of our moderators verified the
 * pair. The partner can only follow our case if it is shared with partners,
 * so a lost post whose family opted out is never proposed.
 */
class OutboundMatchSender
{
    public function __construct(
        private MeidamDocumentBuilder $builder,
        private PiiRedactor $redactor,
    ) {}

    /**
     * Why the pair can't be sent, or null when it can.
     */
    public function blocker(ExchangeInboundCase $inbound, PetComparison $comparison): ?string
    {
        if ($comparison->found_pet_id !== $inbound->found_pet_id) {
            return 'La coincidencia no es de este caso.';
        }

        if (! $inbound->partner->acceptsOutboundMatches()) {
            return 'Falta cargar la dirección y la clave de la plataforma.';
        }

        $lost = $comparison->lostPet;

        if (! $lost instanceof LostPet || ! $lost->isSharedWithPartners()) {
            return 'La familia no comparte su caso con otras plataformas.';
        }

        return null;
    }

    /**
     * Records the proposal and queues it. Sending the same pair twice returns
     * the first record.
     */
    public function queue(ExchangeInboundCase $inbound, PetComparison $comparison, User $moderator, ?string $note): ExchangeOutboundMatch
    {
        $match = ExchangeOutboundMatch::query()->firstOrCreate([
            'exchange_inbound_case_id' => $inbound->id,
            'pet_comparison_id' => $comparison->id,
        ], [
            'exchange_partner_id' => $inbound->exchange_partner_id,
            'status' => ExchangeOutboundMatch::PENDING,
            'note' => $note !== null && $note !== '' ? $this->redactor->hideContact($note) : null,
            'sent_by' => $moderator->id,
        ]);

        if ($match->wasRecentlyCreated || $match->status === ExchangeOutboundMatch::FAILED) {
            SendOutboundMatchJob::dispatch($match->id);
        }

        activity('meidam')->causedBy($moderator)->performedOn($inbound)->withProperties(['comparison' => $comparison->id])->log('avisó una coincidencia a una plataforma aliada');

        return $match;
    }

    public function send(ExchangeOutboundMatch $match): void
    {
        $inbound = $match->inboundCase;
        $comparison = $match->comparison;
        $partner = $match->partner;
        $pet = $comparison->lostPet?->petable;

        if ($pet === null || ($blocker = $this->blocker($inbound, $comparison)) !== null) {
            $match->update(['status' => ExchangeOutboundMatch::FAILED, 'error' => $blocker ?? 'El caso perdido ya no existe.']);

            return;
        }

        try {
            $response = Http::withToken((string) $partner->outbound_key)
                ->acceptJson()
                ->withOptions(['allow_redirects' => false])
                ->connectTimeout(5)
                ->timeout(20)
                ->post(rtrim((string) $partner->outbound_base_url, '/').'/matches', $this->proposal($inbound, $comparison, $pet, $match->note));
        } catch (Throwable $e) {
            $match->update(['status' => ExchangeOutboundMatch::FAILED, 'error' => mb_substr($e->getMessage(), 0, 500)]);

            return;
        }

        $match->update($response->successful() ? [
            'status' => ExchangeOutboundMatch::SENT,
            'receipt' => is_string($response->json('id')) ? $response->json('id') : null,
            'response_status' => $response->status(),
            'error' => null,
            'sent_at' => now(),
        ] : [
            'status' => ExchangeOutboundMatch::FAILED,
            'response_status' => $response->status(),
            'error' => mb_substr((string) ($response->json('detail') ?? $response->json('title') ?? $response->body()), 0, 500),
        ]);
    }

    /**
     * A MatchProposal as MEIDAM-AR Intercambio defines it: their case, then ours.
     *
     * @return array<string, mixed>
     */
    private function proposal(ExchangeInboundCase $inbound, PetComparison $comparison, Pet $pet, ?string $note): array
    {
        return array_filter([
            'case' => $inbound->origin(),
            'candidate' => $this->builder->origin($pet),
            'score' => min(100, max(0, (int) $comparison->match)),
            'note' => $note,
        ], fn (mixed $value): bool => $value !== null);
    }
}
