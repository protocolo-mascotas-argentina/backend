<?php

namespace Tests\Feature;

use App\Http\Controllers\CredentialReissueController;
use App\Http\Controllers\CredentialRenewalController;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\PetCredentialRevision;
use App\Models\User;
use App\Services\Credential\CredentialIssuer;
use App\Utils\Enums\CredentialPlan;
use App\Utils\Enums\CredentialStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CredentialRenewalController::class)]
#[CoversClass(CredentialReissueController::class)]
#[CoversClass(CredentialIssuer::class)]
class CredentialRenewalAndReissueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

    }

    private function ownedCredential(User $owner, array $overrides = []): PetCredential
    {
        return PetCredential::factory()
            ->forPet(Pet::factory()->create(['name' => 'Rocco']))
            ->create(array_merge(['user_id' => $owner->id, 'pet_name' => 'Rocco'], $overrides));
    }

    public function test_a_renewal_inside_the_grace_window_continues_the_old_period(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $expiredAt = now()->subDays(5)->startOfDay();

        $credential = $this->ownedCredential($owner, [
            'expires_at' => $expiredAt,
            'status' => CredentialStatus::Grace,
            'reminders_sent' => ['30', '7'],
        ]);

        $this->actingAs($owner)->post(
            route('credential.renew.store', ['petCredential' => $credential->token]),
            ['plan' => CredentialPlan::Annual->value]
        )->assertRedirect(route('pet.credential', ['petCredential' => $credential->token]));

        $credential->refresh();

        $this->assertSame(CredentialStatus::Active, $credential->status);
        $this->assertSame(
            $expiredAt->copy()->addYear()->toDateString(),
            $credential->expires_at->toDateString()
        );
        $this->assertNull($credential->reminders_sent);
    }

    public function test_a_renewal_after_the_grace_window_starts_today(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        $credential = $this->ownedCredential($owner, [
            'expires_at' => now()->subDays(90),
            'status' => CredentialStatus::Expired,
        ]);

        resolve(CredentialIssuer::class)->renew($credential, CredentialPlan::Annual);

        $this->assertSame(
            now()->addYear()->toDateString(),
            $credential->refresh()->expires_at->toDateString()
        );
    }

    public function test_only_the_family_may_renew(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $stranger = User::factory()->create(['email_verified_at' => now()]);

        $credential = $this->ownedCredential($owner);

        $this->actingAs($stranger)
            ->get(route('credential.renew.show', ['petCredential' => $credential->token]))
            ->assertForbidden();
    }

    public function test_cosmetic_edits_are_free_and_immediate(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = $this->ownedCredential($owner, ['story' => 'Vieja historia']);

        $this->actingAs($owner)->put(
            route('credential.update', ['petCredential' => $credential->token]),
            [
                'story' => 'Llegó a casa un martes de lluvia.',
                'pet_name' => $credential->pet_name,
                'gender' => $credential->gender,
            ]
        )->assertRedirect();

        $credential->refresh();

        $this->assertSame('Llegó a casa un martes de lluvia.', $credential->story);
        $this->assertSame(1, $credential->version);
    }

    public function test_identity_corrections_are_free_and_reissue_the_card_at_once(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = $this->ownedCredential($owner, [
            'pet_name' => 'Roco',
            'registered_at' => now()->subMonths(6),
        ]);

        $this->actingAs($owner)->put(
            route('credential.update', ['petCredential' => $credential->token]),
            ['pet_name' => 'Rocco']
        )->assertRedirect();

        $credential->refresh();

        $this->assertSame('Rocco', $credential->pet_name);
        $this->assertSame(2, $credential->version);
        $this->assertSame('Rocco', $credential->petable->name);

        $revision = PetCredentialRevision::query()->sole();
        $this->assertSame(1, $revision->version);
        $this->assertSame('Roco', $revision->snapshot['pet_name']);
    }

    public function test_an_operator_correction_keeps_the_reason_on_record(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = $this->ownedCredential($owner, ['pet_name' => 'Roco']);

        resolve(CredentialIssuer::class)->reissue(
            credential: $credential,
            changes: ['pet_name' => 'Rocco'],
            reason: 'Error de transcripción nuestro',
        );

        $credential->refresh();

        $this->assertSame('Rocco', $credential->pet_name);
        $this->assertSame('Error de transcripción nuestro', PetCredentialRevision::query()->sole()->reason);
    }
}
