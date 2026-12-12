<?php

namespace Tests\Feature;

use App\Events\PetReunited;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\Process\ProcessReunitedPet;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ProcessReunitedPet::class)]
class ProcessReunitedPetTest extends TestCase
{
    use RefreshDatabase;

    private function makeReunitedSubmission(LostPet $lostPet, User $user): FormSubmission
    {
        return FormSubmission::create([
            'user_id' => $user->id,
            'type' => FormType::REUNITED_PET->value,
            'form_id' => 'reunited-pet-v1',
            'event_id' => date('Ymd').'-RP-'.Str::random(20),
            'payload' => json_encode([
                'pet_species' => Species::DOG->value,
                'pet_name' => 'Firulais',
                'pet_gender' => 'male',
                'lost_token' => $lostPet->token,
                'day' => now()->day,
                'month' => now()->month,
                'year' => now()->year,
                'story' => 'Volvió a casa',
            ]),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
        ]);
    }

    public function test_marks_lost_post_reunited_and_dispatches_event(): void
    {
        Event::fake([PetReunited::class]);

        $user = User::factory()->create();
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = LostPet::factory()->create([
            'token' => date('Ymd').'-LD-'.Str::random(20),
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $submission = $this->makeReunitedSubmission($lostPet, $user);

        app(ProcessReunitedPet::class)->execute($submission);

        $fresh = $lostPet->fresh();
        $reunitedPet = ReunitedPet::where('token', $submission->event_id)->firstOrFail();

        $this->assertSame(PostStatus::REUNITED->value, $fresh->status);
        $this->assertSame($reunitedPet->id, $fresh->reunited_pet_id);
        $this->assertNotNull($fresh->reunited_at);
        $this->assertSame($reunitedPet->id, $fresh->reunitedPet?->id);

        Event::assertDispatched(
            PetReunited::class,
            fn (PetReunited $event) => $event->pet?->id === $pet->id
                && $event->user?->id === $user->id
                && count($event->posts) === 1
        );
    }

    public function test_persists_source_acknowledgements_and_testimonial(): void
    {
        Event::fake([PetReunited::class]);

        $user = User::factory()->create();
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = LostPet::factory()->create([
            'token' => date('Ymd').'-LD-'.Str::random(20),
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $submission = FormSubmission::create([
            'user_id' => $user->id,
            'type' => FormType::REUNITED_PET->value,
            'form_id' => 'reunited-pet-v1',
            'event_id' => date('Ymd').'-RP-'.Str::random(20),
            'payload' => json_encode([
                'pet_species' => Species::DOG->value,
                'pet_name' => 'Firulais',
                'pet_gender' => 'male',
                'lost_token' => $lostPet->token,
                'day' => now()->day,
                'month' => now()->month,
                'year' => now()->year,
                'story' => 'Volvió a casa gracias a un vecino que reconoció el cartel.',
                'source' => 'neighbor',
                'source_detail' => 'Un vecino lo vio en la plaza',
                'acknowledgements' => 'Gracias a la vecina Marta y al refugio Patitas',
                'testimonial' => 'Nunca pierdan la fe, siempre vuelven a casa',
                'testimonial_author' => 'Familia Pérez',
                'testimonial_consent' => '1',
            ]),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
        ]);

        app(ProcessReunitedPet::class)->execute($submission);

        $reunitedPet = ReunitedPet::where('token', $submission->event_id)->firstOrFail();

        $this->assertSame('neighbor', $reunitedPet->source);
        $this->assertSame('Un vecino lo vio en la plaza', $reunitedPet->source_detail);
        $this->assertSame('Gracias a la vecina Marta y al refugio Patitas', $reunitedPet->acknowledgements);
        $this->assertSame('Nunca pierdan la fe, siempre vuelven a casa', $reunitedPet->testimonial);
        $this->assertSame('Familia Pérez', $reunitedPet->testimonial_author);
        $this->assertTrue($reunitedPet->testimonial_consent);
    }

    private function makeBridgeSubmission(LostPet $lostPet, User $user, array $overrides = []): FormSubmission
    {
        return FormSubmission::create([
            'user_id' => $user->id,
            'type' => FormType::REUNITED_PET->value,
            'form_id' => 'reunited-pet-v1',
            'event_id' => date('Ymd').'-RP-'.Str::random(20),
            'payload' => json_encode(array_merge([
                'pet_species' => Species::DOG->value,
                'pet_name' => 'Firulais',
                'pet_gender' => 'male',
                'lost_token' => $lostPet->token,
                'day' => now()->day,
                'month' => now()->month,
                'year' => now()->year,
                'story' => 'Volvió a casa gracias a un vecino que reconoció el cartel.',
                'testimonial' => 'Nunca pierdan la fe, siempre vuelven a casa.',
                'testimonial_author' => 'Familia Pérez',
                'testimonial_consent' => '1',
            ], $overrides)),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
        ]);
    }

    private function makeLostPet(Pet $pet): LostPet
    {
        return LostPet::factory()->create([
            'token' => date('Ymd').'-LD-'.Str::random(20),
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);
    }

    public function test_bridges_testimonial_to_public_gallery_when_consented(): void
    {
        Event::fake([PetReunited::class]);

        $user = User::factory()->create();
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = $this->makeLostPet($pet);
        $submission = $this->makeBridgeSubmission($lostPet, $user);

        app(ProcessReunitedPet::class)->execute($submission);

        $reunitedPet = ReunitedPet::where('token', $submission->event_id)->firstOrFail();
        $testimonial = Testimonial::where('reunited_pet_id', $reunitedPet->id)->firstOrFail();

        $this->assertSame('Familia Pérez', $testimonial->person_name);
        $this->assertSame('Firulais', $testimonial->pet_name);
        $this->assertSame((string) $pet->id, $testimonial->case_number);
        $this->assertSame('Nunca pierdan la fe, siempre vuelven a casa.', $testimonial->public_message);
        $this->assertSame(5, $testimonial->rating);
        $this->assertTrue($testimonial->consent);
        $this->assertFalse($testimonial->approved);
    }

    public function test_does_not_bridge_testimonial_without_consent(): void
    {
        Event::fake([PetReunited::class]);

        $user = User::factory()->create();
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = $this->makeLostPet($pet);
        $submission = $this->makeBridgeSubmission($lostPet, $user, ['testimonial_consent' => '0']);

        app(ProcessReunitedPet::class)->execute($submission);

        $this->assertSame(0, Testimonial::count());
    }

    public function test_does_not_bridge_when_testimonial_empty(): void
    {
        Event::fake([PetReunited::class]);

        $user = User::factory()->create();
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = $this->makeLostPet($pet);
        $submission = $this->makeBridgeSubmission($lostPet, $user, ['testimonial' => '']);

        app(ProcessReunitedPet::class)->execute($submission);

        $this->assertSame(0, Testimonial::count());
    }

    public function test_reprocessing_does_not_duplicate_bridged_testimonial(): void
    {
        Event::fake([PetReunited::class]);

        $user = User::factory()->create();
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = $this->makeLostPet($pet);
        $submission = $this->makeBridgeSubmission($lostPet, $user);

        app(ProcessReunitedPet::class)->execute($submission);
        app(ProcessReunitedPet::class)->execute($submission->fresh());

        $this->assertSame(1, Testimonial::count());
    }

    public function test_bridges_testimonial_when_consent_bypassed(): void
    {
        Event::fake([PetReunited::class]);

        $user = User::factory()->create();
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = $this->makeLostPet($pet);
        $submission = $this->makeBridgeSubmission($lostPet, $user, ['testimonial_consent' => '0']);

        app(ProcessReunitedPet::class)->execute($submission, bypassConsent: true);

        $reunitedPet = ReunitedPet::where('token', $submission->event_id)->firstOrFail();
        $testimonial = Testimonial::where('reunited_pet_id', $reunitedPet->id)->firstOrFail();

        $this->assertTrue($testimonial->consent);
        $this->assertFalse($testimonial->approved);
    }

    public function test_bypass_still_requires_a_testimonial_message(): void
    {
        Event::fake([PetReunited::class]);

        $user = User::factory()->create();
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = $this->makeLostPet($pet);
        $submission = $this->makeBridgeSubmission($lostPet, $user, ['testimonial' => '', 'testimonial_consent' => '0']);

        app(ProcessReunitedPet::class)->execute($submission, bypassConsent: true);

        $this->assertSame(0, Testimonial::count());
    }

    public function test_command_rebridges_already_processed_submission_with_bypass(): void
    {
        Event::fake([PetReunited::class]);

        $user = User::factory()->create();
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = $this->makeLostPet($pet);
        $submission = $this->makeBridgeSubmission($lostPet, $user, ['testimonial_consent' => '0']);

        app(ProcessReunitedPet::class)->execute($submission);
        $this->assertSame(0, Testimonial::count());

        $this->artisan('app:process-reunited-pet', [
            'token' => $submission->event_id,
            '--bypass-consent' => true,
        ])->assertSuccessful();

        $reunitedPet = $submission->fresh()->reportable;
        $testimonial = Testimonial::where('reunited_pet_id', $reunitedPet->id)->firstOrFail();

        $this->assertTrue($testimonial->consent);
        $this->assertSame('Nunca pierdan la fe, siempre vuelven a casa.', $testimonial->public_message);
    }

    public function test_does_not_dispatch_when_submission_has_no_user(): void
    {
        Event::fake([PetReunited::class]);

        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = LostPet::factory()->create([
            'token' => date('Ymd').'-LD-'.Str::random(20),
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $submission = FormSubmission::create([
            'user_id' => null,
            'type' => FormType::REUNITED_PET->value,
            'form_id' => 'reunited-pet-v1',
            'event_id' => date('Ymd').'-RP-'.Str::random(20),
            'payload' => json_encode([
                'pet_species' => Species::DOG->value,
                'pet_name' => 'Firulais',
                'lost_token' => $lostPet->token,
                'day' => now()->day,
                'month' => now()->month,
                'year' => now()->year,
            ]),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
        ]);

        app(ProcessReunitedPet::class)->execute($submission);

        $this->assertSame(PostStatus::ACTIVE->value, $lostPet->fresh()->status);
        Event::assertNotDispatched(PetReunited::class);
    }
}
