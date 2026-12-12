<?php

namespace Tests\Feature\Sponsors;

use App\Contracts\ResolvesZoneSponsor;
use App\Jobs\SendPetSearchReminderJob;
use App\Mail\PetSearchReminderDigest;
use App\Models\Location;
use App\Models\LostPet;
use App\Services\Journey\BuildJourneyDigest;
use App\Services\Sponsors\PlacementCatalog;
use App\Services\Sponsors\ZoneResolver;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\Sponsors\Concerns\BuildsSponsorships;
use Tests\TestCase;

#[CoversClass(SendPetSearchReminderJob::class)]
#[CoversClass(PetSearchReminderDigest::class)]
class SponsorDigestFooterTest extends TestCase
{
    use BuildsSponsorships;
    use DatabaseTransactions;

    private function lostPetIn(string $city): LostPet
    {
        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create([
                'zone' => '',
                'city' => $city,
                'state' => 'Buenos Aires',
            ])->id,
        ]);
    }

    public function test_a_digest_carries_one_sponsor_block_for_its_zone(): void
    {
        Mail::fake();

        $zone = $this->zone('Berazategui');
        $contract = $this->sponsorship($zone, PlacementCatalog::ALERT_DIGEST_FOOTER);
        $post = $this->lostPetIn('Berazategui');

        (new SendPetSearchReminderJob(
            recipientEmail: 'familia@example.com',
            contactName: 'Ana',
            postRefs: [['type' => 'lost', 'id' => $post->id]],
        ))->handle(
            app(BuildJourneyDigest::class),
            app(ZoneResolver::class),
            app(ResolvesZoneSponsor::class),
        );

        Mail::assertSent(PetSearchReminderDigest::class, function (PetSearchReminderDigest $mail) use ($contract): bool {
            $rendered = $mail->render();

            return $mail->sponsor !== null
                && $mail->sponsor->sponsorName === $contract->sponsor->name
                && str_contains($rendered, 'Patrocinador de esta zona')
                && str_contains($rendered, $contract->sponsor->name);
        });
    }

    public function test_a_digest_without_a_canonical_zone_carries_no_sponsor(): void
    {
        Mail::fake();

        $this->sponsorship($this->zone('Berazategui'), PlacementCatalog::ALERT_DIGEST_FOOTER);
        $post = $this->lostPetIn('Rosario');

        (new SendPetSearchReminderJob(
            recipientEmail: 'familia@example.com',
            contactName: 'Ana',
            postRefs: [['type' => 'lost', 'id' => $post->id]],
        ))->handle(
            app(BuildJourneyDigest::class),
            app(ZoneResolver::class),
            app(ResolvesZoneSponsor::class),
        );

        Mail::assertSent(PetSearchReminderDigest::class, fn (PetSearchReminderDigest $mail): bool => $mail->sponsor === null);
    }
}
