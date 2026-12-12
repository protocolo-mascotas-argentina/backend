<?php

namespace Tests\Feature\QuickPost;

use App\Ai\Agents\PetAttributesAgent;
use App\Enums\FormFunnelStage;
use App\Http\Controllers\QuickPostController;
use App\Models\FormFunnelEvent;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetInstructionSet;
use App\Models\PostDraft;
use App\Models\User;
use App\Services\QuickPost\QuickPostReview;
use App\Settings\QuickPostSettings;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(QuickPostReview::class)]
#[CoversClass(QuickPostController::class)]
class QuickPostReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Queue::fake();
        QuickPostSettings::fake(['enabled' => true, 'dailyLimit' => 3, 'publishBeforeVerify' => true]);
        config(['biz.pet_attributes.ai_enabled' => true]);

        $this->user = User::factory()->create();
    }

    public function test_the_photos_are_not_checked_before_publishing(): void
    {
        PetAttributesAgent::fake();
        $draft = $this->open();

        $this->send($draft)->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));

        $this->assertNotNull($draft->refresh()->submitted_at);
        $this->assertNull($draft->ai_check);
        PetAttributesAgent::assertNeverPrompted();
    }

    public function test_the_indications_no_longer_ask_for_a_tick_and_are_shown_after_publishing(): void
    {
        $set = PetInstructionSet::factory()->forLost(Species::DOG)->create(['headline' => 'Antes de salir a buscar']);
        $set->items()->create(['icon' => 'camera', 'title' => 'Fotos reales', 'body' => 'Nada de fotos bajadas de internet.', 'position' => 1, 'enabled' => true]);
        $draft = $this->open();

        $this->actingAs($this->user)
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertDontSee('Fotos reales')
            ->assertDontSee('instructions_accepted', false);

        $this->actingAs($this->user)
            ->postJson(route('quick-post.lost.store', ['species' => 'perro']), $this->fields($draft))
            ->assertOk()
            ->assertExactJson(['redirect' => route('submissions.complete', ['token' => $draft->event_id])]);

        $this->actingAs($this->user)
            ->get(route('submissions.complete', ['token' => $draft->event_id]))
            ->assertOk()
            ->assertSee('Antes de salir a buscar')
            ->assertSee('Fotos reales');
    }

    public function test_the_size_and_colour_the_family_picked_still_reach_the_post(): void
    {
        $draft = $this->open();

        $this->send($draft, ['pet_size' => 3, 'pet_coat_color_1' => '#FFFFFF'])
            ->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));

        $payload = FormSubmission::query()->sole()->getPayload();
        $this->assertSame(3, (int) $payload['pet_size']);
        $this->assertSame('#FFFFFF', $payload['pet_coat_color_1']);
    }

    public function test_a_colour_outside_the_palette_is_rejected(): void
    {
        $draft = $this->open();

        $this->send($draft, ['pet_coat_color_1' => '#123456'])->assertSessionHasErrors('pet_coat_color_1');
    }

    public function test_a_lost_post_that_looks_already_published_is_asked_about(): void
    {
        $existing = $this->existingLostPost('Toby', 'M');
        $draft = $this->open();

        $this->send($draft)
            ->assertRedirect(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertSessionHas('duplicate_url', route('pet.profile', ['pet' => $existing->petable]));

        $this->assertSame(0, FormSubmission::query()->count());
        $this->assertFunnel($draft, FormFunnelStage::Duplicate);

        $this->actingAs($this->user)
            ->withSession(['duplicate_url' => route('pet.profile', ['pet' => $existing->petable])])
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertSee('¿Ya publicaste a Toby?');
    }

    public function test_no_es_otra_publishes_and_tells_the_pipeline_not_to_drop_it(): void
    {
        $this->existingLostPost('Toby', 'M');
        $draft = $this->open();
        $this->send($draft);

        $this->send($draft, ['duplicate_dismissed' => 'Y'])
            ->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));

        $this->assertSame('Y', FormSubmission::query()->sole()->getPayload()['duplicate_dismissed']);
    }

    public function test_a_different_name_is_not_a_repeat(): void
    {
        $this->existingLostPost('Luna', 'F');
        $draft = $this->open();

        $this->send($draft)->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));
    }

    public function test_leaving_for_the_full_form_is_counted(): void
    {
        $draft = $this->open();

        $this->actingAs($this->user)
            ->get(route('quick-post.lost.wizard', ['species' => 'perro']))
            ->assertRedirect(route('lost-dogs.create', ['completo' => 1]));

        $this->assertFunnel($draft, FormFunnelStage::ToWizard);
    }

    private function open(): PostDraft
    {
        $this->actingAs($this->user)->get(route('quick-post.lost.create', ['species' => 'perro']))->assertOk();

        return PostDraft::query()->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function send(PostDraft $draft, array $overrides = []): TestResponse
    {
        return $this->actingAs($this->user)->post(route('quick-post.lost.store', ['species' => 'perro']), $this->fields($draft, $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function fields(PostDraft $draft, array $overrides = []): array
    {
        $photo = 'photo_'.md5($draft->event_id).'.jpg';
        Storage::disk('public')->put('uploads/'.$draft->event_id.'/'.$photo, 'fake-'.$photo);

        return array_merge([
            'event_id' => $draft->event_id,
            'uploaded_photos' => [$photo],
            'pet_name' => 'Toby',
            'pet_gender' => 'M',
            'day' => now()->day,
            'month' => now()->month,
            'year' => now()->year,
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'storytelling' => 'Se escapó del patio cuando entró el repartidor y salió corriendo hacia la avenida.',
            'collar' => 'N',
            'contact_phone' => '2214567890',
        ], $overrides);
    }

    private function existingLostPost(string $name, string $gender): LostPet
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value, 'name' => $name, 'gender' => $gender]);

        return LostPet::factory()->create([
            'petable_type' => $pet->getMorphClass(),
            'petable_id' => $pet->id,
            'lost_at' => now(),
            'pet_name' => $name,
            'gender' => $gender,
        ]);
    }

    private function assertFunnel(PostDraft $draft, FormFunnelStage $stage): void
    {
        $this->assertTrue(
            FormFunnelEvent::query()->where('event_id', $draft->event_id)->where('stage', $stage)->exists(),
            "Expected the funnel to record {$stage->value}.",
        );
    }
}
