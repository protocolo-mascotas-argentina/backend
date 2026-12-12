<?php

namespace Tests\Feature;

use App\Events\FoundPetCareFlagChanged;
use App\Http\Controllers\FoundPetCareFlagController;
use App\Listeners\NotifyCareFlagChanged;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\FoundPetCareFlagChanged as FoundPetCareFlagChangedNotification;
use App\Utils\Enums\FoundPetCareFlag;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(FoundPetCareFlagController::class)]
#[CoversClass(NotifyCareFlagChanged::class)]
#[CoversClass(FoundPetCareFlagChangedNotification::class)]
class FoundPetCareFlagTest extends TestCase
{
    use DatabaseTransactions;

    public function test_holder_can_flag_pet_up_for_adoption(): void
    {
        Event::fake([FoundPetCareFlagChanged::class]);

        [$pet, $foundPet, $holder] = $this->transitPost();

        $response = $this->actingAs($holder)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Adoption->value,
            'raised' => true,
        ]);

        $response->assertOk();
        $response->assertJson(['status' => 'success', 'raised' => true]);

        $this->assertNotNull($foundPet->fresh()->adoption_flagged_at);

        Event::assertDispatched(
            FoundPetCareFlagChanged::class,
            fn (FoundPetCareFlagChanged $event): bool => $event->flag === FoundPetCareFlag::Adoption
                && $event->raised === true
                && $event->post->is($foundPet)
        );

        $this->assertDatabaseHas((new Activity)->getTable(), [
            'subject_type' => Pet::class,
            'subject_id' => $pet->id,
            'description' => 'marcó la mascota en adopción',
        ]);
    }

    public function test_holder_can_ask_for_a_new_transit_with_a_reason(): void
    {
        [$pet, $foundPet, $holder] = $this->transitPost();

        $response = $this->actingAs($holder)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Transit->value,
            'raised' => true,
            'reason' => 'Me mudo la semana que viene y no puedo llevarla.',
        ]);

        $response->assertOk();

        $foundPet->refresh();

        $this->assertNotNull($foundPet->transit_flagged_at);
        $this->assertSame('Me mudo la semana que viene y no puedo llevarla.', $foundPet->transit_reason);
    }

    public function test_lowering_the_transit_flag_clears_its_reason(): void
    {
        [$pet, $foundPet, $holder] = $this->transitPost([
            'transit_flagged_at' => now(),
            'transit_reason' => 'Motivo anterior',
        ]);

        $response = $this->actingAs($holder)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Transit->value,
            'raised' => false,
        ]);

        $response->assertOk();

        $foundPet->refresh();

        $this->assertNull($foundPet->transit_flagged_at);
        $this->assertNull($foundPet->transit_reason);
    }

    public function test_flags_are_independent_and_leave_the_post_active(): void
    {
        [$pet, $foundPet, $holder] = $this->transitPost();

        $this->actingAs($holder)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Adoption->value,
            'raised' => true,
        ])->assertOk();

        $this->actingAs($holder)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Transit->value,
            'raised' => true,
        ])->assertOk();

        $foundPet->refresh();

        $this->assertNotNull($foundPet->adoption_flagged_at);
        $this->assertNotNull($foundPet->transit_flagged_at);
        $this->assertSame(PostStatus::ACTIVE->value, $foundPet->status);
        $this->assertCount(2, $foundPet->activeCareFlags());
    }

    public function test_repeating_the_current_state_changes_nothing(): void
    {
        [$pet, $foundPet, $holder] = $this->transitPost(['adoption_flagged_at' => now()->subDay()]);

        $flaggedAt = $foundPet->fresh()->adoption_flagged_at;

        $response = $this->actingAs($holder)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Adoption->value,
            'raised' => true,
        ]);

        $response->assertStatus(400);
        $response->assertJson(['msg' => 'Sin cambios']);

        $this->assertEquals($flaggedAt, $foundPet->fresh()->adoption_flagged_at);
    }

    public function test_an_inactive_post_cannot_be_flagged(): void
    {
        [$pet, $foundPet, $holder] = $this->transitPost(['status' => PostStatus::REUNITED->value]);

        $response = $this->actingAs($holder)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Adoption->value,
            'raised' => true,
        ]);

        $response->assertStatus(400);
        $this->assertNull($foundPet->fresh()->adoption_flagged_at);
    }

    public function test_a_lost_pet_post_cannot_be_flagged(): void
    {
        $pet = Pet::factory()->create();
        $holder = User::factory()->create();

        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $holder->id,
            'status' => PostStatus::ACTIVE->value,
        ]);
        $pet->lostPet()->save($lostPet);

        $response = $this->actingAs($holder)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Adoption->value,
            'raised' => true,
        ]);

        $response->assertForbidden();
    }

    public function test_another_user_cannot_flag_someone_elses_post(): void
    {
        [$pet, $foundPet] = $this->transitPost();

        $stranger = User::factory()->create();

        $response = $this->actingAs($stranger)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Adoption->value,
            'raised' => true,
        ]);

        $response->assertForbidden();
        $this->assertNull($foundPet->fresh()->adoption_flagged_at);
    }

    public function test_guests_cannot_flag_a_post(): void
    {
        [$pet, $foundPet] = $this->transitPost();

        $response = $this->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Adoption->value,
            'raised' => true,
        ]);

        $response->assertForbidden();
        $this->assertNull($foundPet->fresh()->adoption_flagged_at);
    }

    public function test_staff_can_flag_any_post(): void
    {
        [$pet, $foundPet] = $this->transitPost();

        Permission::firstOrCreate(['name' => 'edit pet', 'guard_name' => 'web']);

        $staff = User::factory()->create();
        $staff->givePermissionTo('edit pet');

        $this->actingAs($staff)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => FoundPetCareFlag::Adoption->value,
            'raised' => true,
        ])->assertOk();

        $this->assertNotNull($foundPet->fresh()->adoption_flagged_at);
    }

    public function test_an_unknown_flag_is_rejected(): void
    {
        [$pet, $foundPet, $holder] = $this->transitPost();

        $this->actingAs($holder)->postJson(route('pet.care-flag.update', $pet), [
            'flag' => 'sponsorship',
            'raised' => true,
        ])->assertStatus(422);
    }

    public function test_the_profile_announces_the_raised_flags(): void
    {
        [$pet] = $this->transitPost([
            'adoption_flagged_at' => now(),
            'transit_flagged_at' => now(),
            'transit_reason' => 'Tengo otra mascota que no la acepta.',
        ]);

        $response = $this->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertSee('En adopción', false);
        $response->assertSee('Se busca nuevo tránsito', false);
        $response->assertSee('Tengo otra mascota que no la acepta.', false);
    }

    public function test_the_profile_stays_quiet_without_flags(): void
    {
        [$pet] = $this->transitPost();

        $response = $this->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertDontSee('Se busca nuevo tránsito', false);
    }

    public function test_the_found_listing_exposes_the_raised_flags(): void
    {
        Cache::flush();

        [$pet, $foundPet] = $this->transitPost(['adoption_flagged_at' => now()]);

        $response = $this->postJson(route('api.listing.found.fetch'), [
            'pet_species' => $foundPet->species,
            'page' => 1,
        ]);

        $response->assertOk();

        $listed = collect($response->json('pets'))->firstWhere('post_id', $foundPet->id);

        $this->assertNotNull($listed, 'The flagged post is missing from the found listing.');
        $this->assertSame(
            [FoundPetCareFlag::Adoption->value],
            collect($listed['care_flags'])->pluck('flag')->all()
        );
    }

    public function test_the_moderation_chat_is_told_about_a_raised_flag(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => '-1001234567890']);

        [$pet, $foundPet, $holder] = $this->transitPost();

        $event = new FoundPetCareFlagChanged(
            $holder,
            $pet,
            $foundPet,
            FoundPetCareFlag::Transit,
            true,
            'Me mudo la semana que viene.',
        );

        (new NotifyCareFlagChanged)->handle($event);

        Notification::assertSentOnDemand(
            FoundPetCareFlagChangedNotification::class,
            function (FoundPetCareFlagChangedNotification $notification, array $channels, object $notifiable): bool {
                return $notification->flag === FoundPetCareFlag::Transit
                    && $notification->raised === true
                    && $channels === ['telegram']
                    && $notifiable->routes['telegram'] === '-1001234567890';
            }
        );
    }

    public function test_no_chat_configured_means_no_telegram_call(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => null]);

        [$pet, $foundPet, $holder] = $this->transitPost();

        (new NotifyCareFlagChanged)->handle(new FoundPetCareFlagChanged(
            $holder,
            $pet,
            $foundPet,
            FoundPetCareFlag::Adoption,
            true,
        ));

        Notification::assertNothingSent();
    }

    public function test_the_holder_sees_the_care_toggles_on_their_post(): void
    {
        [$pet, , $holder] = $this->transitPost();

        $response = $this->actingAs($holder)->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertSee('Adopción y nuevo tránsito', false);
        $response->assertSee(route('pet.care-flag.update', $pet), false);
    }

    public function test_a_visitor_does_not_see_the_care_toggles(): void
    {
        [$pet] = $this->transitPost();

        $response = $this->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertDontSee('Adopción y nuevo tránsito', false);
    }

    /**
     * A pet in tránsito with its holder.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{0: Pet, 1: FoundPet, 2: User}
     */
    private function transitPost(array $attributes = []): array
    {
        $pet = Pet::factory()->create(['name' => 'Nube']);
        $holder = User::factory()->create();

        $foundPet = FoundPet::factory()->create(array_merge([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $holder->id,
            'status' => PostStatus::ACTIVE->value,
        ], $attributes));

        $pet->foundPet()->save($foundPet);

        return [$pet->refresh(), $foundPet, $holder];
    }
}
