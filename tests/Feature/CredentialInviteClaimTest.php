<?php

namespace Tests\Feature;

use App\Http\Controllers\CredentialInviteController;
use App\Models\Contact;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\User;
use App\Services\Credential\CredentialClaimService;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CredentialInviteController::class)]
#[CoversClass(CredentialClaimService::class)]
class CredentialInviteClaimTest extends TestCase
{
    use RefreshDatabase;

    private function guestPostFor(Pet $pet, string $email): LostPet
    {
        return LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'user_id' => null,
            'contact_id' => Contact::factory()->create(['email' => $email])->id,
        ]);
    }

    public function test_an_unsigned_invitation_is_refused(): void
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('credential.invite', ['pet' => $pet->id]))
            ->assertForbidden();
    }

    public function test_the_signed_invitation_claims_an_ownerless_post_for_the_matching_account(): void
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $post = $this->guestPostFor($pet, 'familia@example.com');

        $user = User::factory()->create([
            'email' => 'familia@example.com',
            'email_verified_at' => now(),
        ]);

        $url = resolve(CredentialClaimService::class)->inviteUrl($pet);

        $this->actingAs($user)->get($url)
            ->assertRedirect(route('credential-dogs.create', ['pet' => $pet->id]));

        $this->assertSame($user->id, $post->refresh()->user_id);
    }

    public function test_a_post_that_already_belongs_to_someone_is_never_reassigned(): void
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $owner = User::factory()->create(['email_verified_at' => now()]);

        $post = LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'user_id' => $owner->id,
        ]);

        $intruder = User::factory()->create(['email_verified_at' => now()]);
        $url = resolve(CredentialClaimService::class)->inviteUrl($pet);

        $this->actingAs($intruder)->get($url)
            ->assertRedirect(route('credential.landing'));

        $this->assertSame($owner->id, $post->refresh()->user_id);
    }

    public function test_an_invitation_for_a_pet_that_already_has_a_card_leads_to_the_card(): void
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $credential = PetCredential::factory()->forPet($pet)->create();

        $user = User::factory()->create(['email_verified_at' => now()]);
        $url = resolve(CredentialClaimService::class)->inviteUrl($pet);

        $this->actingAs($user)->get($url)
            ->assertRedirect($credential->publicUrl());
    }

    public function test_a_guest_following_the_invitation_is_sent_to_log_in(): void
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $this->guestPostFor($pet, 'familia@example.com');

        $url = resolve(CredentialClaimService::class)->inviteUrl($pet);

        $this->get($url)->assertRedirect(route('login'));
    }
}
