<?php

namespace Tests\Feature;

use App\Http\Controllers\FoundDogsController;
use App\Http\Controllers\LostDogsController;
use App\Models\Breed;
use App\Models\FormSubmission;
use App\Models\PetInstructionSet;
use App\Models\User;
use App\Services\Instructions\PetInstructionService;
use App\Utils\Enums\PostType;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(PetInstructionService::class)]
#[CoversClass(LostDogsController::class)]
#[CoversClass(FoundDogsController::class)]
class PrePostInstructionsTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeRecaptcha();
        Storage::fake('public');
        Queue::fake();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_the_lost_form_opens_on_the_instructions_step(): void
    {
        $set = $this->makeSet(PostType::LOST, Species::DOG);

        $response = $this->get(route('lost-dogs.create'));

        $response->assertOk();
        $response->assertSee('data-step="instrucciones"', false);
        $response->assertSee("{ id: 'instrucciones', label: 'Antes de publicar' }", false);
        $response->assertSee($set->headline);
        $response->assertSee('Fotos reales');
        $response->assertSee('name="instructions_accepted"', false);
        $response->assertSee("{ field: 'instructions_accepted', rule: 'checked'", false);
        $response->assertSee('data-instruction-card="1"', false);
    }

    /**
     * The deck is read one card at a time: every indication is its own card,
     * and the tick that unlocks the form rides on the last one.
     */
    public function test_the_indications_are_shown_one_card_at_a_time(): void
    {
        $set = $this->makeSet(PostType::LOST, Species::DOG);
        $set->items()->create([
            'icon' => 'map',
            'title' => 'Fecha y zona exactas',
            'body' => 'Cargá el día real.',
            'position' => 2,
            'enabled' => true,
        ]);

        $response = $this->get(route('lost-dogs.create'));

        $response->assertOk();
        $response->assertSee('data-instruction-card="1"', false);
        $response->assertSee('data-instruction-card="2"', false);
        $response->assertSee('cardIndex === 0', false);
        $response->assertSee('cardIndex === 1', false);
        $response->assertSee('Siguiente');
        $response->assertSee('Continuar al formulario');
    }

    /**
     * Cards carry an SVG icon, never an emoji — including cards saved back
     * when the icon field still held one.
     */
    public function test_cards_show_an_svg_icon_and_never_an_emoji(): void
    {
        $set = $this->makeSet(PostType::LOST, Species::DOG);
        $set->items()->create([
            'icon' => '🔐',
            'title' => 'Tarjeta vieja',
            'body' => 'Guardada con emoji.',
            'position' => 2,
            'enabled' => true,
        ]);

        $response = $this->get(route('lost-dogs.create'));

        $response->assertOk();
        $response->assertSee('h-8 w-8 text-white', false);
        $response->assertDontSee('🔐');
    }

    /**
     * Three green boxes used to say who you are, what you are posting and that
     * it is free. One quiet line says all three.
     */
    public function test_the_form_opens_with_one_line_of_context(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertOk();
        $response->assertSee('Publicás como');
        $response->assertSee('Perro perdido');
        $response->assertSee('Publicar es sin cargo.', false);

        $response->assertDontSee('Sesión Activa');
        $response->assertDontSee('Publicar es gratuito.');
    }

    public function test_the_found_form_states_its_context_once(): void
    {
        $response = $this->get(route('found-cats.create'));

        $response->assertOk();
        $response->assertSee('Gato encontrado y retenido');
        $response->assertSee('Publicar es sin cargo.', false);

        $response->assertDontSee('Sesión Activa');
        $response->assertDontSee('Reportar una mascota encontrada nunca tiene costo.');
        $response->assertDontSee('Estás por publicar un');
    }

    /**
     * The buttons below the deck must not jump as the family pages through, so
     * every card is rendered into the same grid cell and merely hidden.
     */
    public function test_the_cards_are_stacked_so_the_deck_keeps_one_height(): void
    {
        $this->makeSet(PostType::LOST, Species::DOG);

        $response = $this->get(route('lost-dogs.create'));

        $response->assertSee('col-start-1 row-start-1', false);
        $response->assertSee(':aria-hidden="cardIndex !== 0"', false);
    }

    /**
     * Two forward buttons on one screen is one too many: the sticky bar steps
     * aside while the deck carries its own.
     */
    public function test_the_wizard_bar_stands_down_on_the_instructions_step(): void
    {
        $this->makeSet(PostType::LOST, Species::DOG);

        $response = $this->get(route('lost-dogs.create'));

        $response->assertSee('x-show="current !== \'instrucciones\'"', false);
    }

    public function test_the_instructions_step_is_the_first_step_of_the_wizard(): void
    {
        $this->makeSet(PostType::LOST, Species::DOG);

        $response = $this->get(route('lost-dogs.create'));

        $response->assertSeeInOrder([
            "{ id: 'instrucciones'",
            "{ id: 'mascota'",
            "{ id: 'revisar'",
        ], false);
    }

    public function test_the_found_form_shows_its_own_instructions(): void
    {
        $this->makeSet(PostType::LOST, Species::DOG, ['headline' => 'Instructivo de perdidos']);
        $this->makeSet(PostType::FOUND, Species::DOG, ['headline' => 'Instructivo de encontrados']);

        $response = $this->get(route('found-dogs.create'));

        $response->assertOk();
        $response->assertSee('Instructivo de encontrados');
        $response->assertDontSee('Instructivo de perdidos');
    }

    public function test_a_set_for_every_species_covers_a_form_with_no_specific_set(): void
    {
        $this->makeSet(PostType::LOST, Species::ANY, ['headline' => 'Para toda especie']);

        $response = $this->get(route('lost-cats.create'));

        $response->assertOk();
        $response->assertSee('Para toda especie');
    }

    public function test_the_species_set_wins_over_the_one_for_every_species(): void
    {
        $this->makeSet(PostType::LOST, Species::ANY, ['headline' => 'Para toda especie']);
        $this->makeSet(PostType::LOST, Species::CAT, ['headline' => 'Sólo para felinos']);

        $response = $this->get(route('lost-cats.create'));

        $response->assertSee('Sólo para felinos');
        $response->assertDontSee('Para toda especie');
    }

    public function test_a_disabled_set_leaves_the_form_untouched(): void
    {
        $this->makeSet(PostType::LOST, Species::DOG, ['enabled' => false]);

        $response = $this->get(route('lost-dogs.create'));

        $response->assertOk();
        $response->assertDontSee('data-step="instrucciones"', false);
    }

    /**
     * A step that shows nothing but still demands a tick is a dead end.
     */
    public function test_a_set_without_indications_leaves_the_form_untouched(): void
    {
        PetInstructionSet::factory()->forLost(Species::DOG)->create();

        $response = $this->get(route('lost-dogs.create'));

        $response->assertOk();
        $response->assertDontSee('data-step="instrucciones"', false);
    }

    public function test_the_step_disappears_once_the_family_accepted_it(): void
    {
        $set = $this->makeSet(PostType::LOST, Species::DOG);
        $this->acceptFor($this->user, $set);

        $response = $this->get(route('lost-dogs.create'));

        $response->assertOk();
        $response->assertDontSee('data-step="instrucciones"', false);
    }

    public function test_a_new_revision_asks_for_the_reading_again(): void
    {
        $set = $this->makeSet(PostType::LOST, Species::DOG);
        $this->acceptFor($this->user, $set);

        $set->increment('revision');

        $response = $this->get(route('lost-dogs.create'));

        $response->assertOk();
        $response->assertSee('data-step="instrucciones"', false);
    }

    public function test_publishing_without_accepting_is_rejected(): void
    {
        $this->makeSet(PostType::LOST, Species::DOG);

        $response = $this->post(route('lost-dogs.store'), $this->validLostDogPayload());

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['instructions_accepted']);
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_publishing_records_the_acceptance(): void
    {
        $set = $this->makeSet(PostType::LOST, Species::DOG);

        $payload = $this->validLostDogPayload();
        $payload['instructions_accepted'] = '1';

        $response = $this->post(route('lost-dogs.store'), $payload);

        $response->assertOk();
        $response->assertJson(['status' => 'OK']);

        $this->assertDatabaseHas('pet_instruction_acceptances', [
            'user_id' => $this->user->id,
            'pet_instruction_set_id' => $set->id,
            'revision' => $set->revision,
        ]);
    }

    /**
     * The acceptance is the record, not form data: it has no business being
     * replayed when an operator reprocesses the submission.
     */
    public function test_the_acceptance_is_kept_out_of_the_submission_payload(): void
    {
        $this->makeSet(PostType::LOST, Species::DOG);

        $payload = $this->validLostDogPayload();
        $payload['instructions_accepted'] = '1';

        $this->post(route('lost-dogs.store'), $payload)->assertOk();

        $submission = FormSubmission::where('event_id', $payload['event_id'])->firstOrFail();

        $this->assertArrayNotHasKey('instructions_accepted', json_decode($submission->payload, true));
    }

    public function test_a_second_post_needs_no_further_acceptance(): void
    {
        $set = $this->makeSet(PostType::LOST, Species::DOG);

        $first = $this->validLostDogPayload();
        $first['instructions_accepted'] = '1';
        $this->post(route('lost-dogs.store'), $first)->assertOk();

        $this->post(route('lost-dogs.store'), $this->validLostDogPayload())->assertOk();

        $this->assertDatabaseCount('pet_instruction_acceptances', 1);
        $this->assertSame(1, $set->acceptances()->count());
    }

    public function test_the_found_form_guards_its_own_submission(): void
    {
        $this->makeSet(PostType::FOUND, Species::DOG);

        $response = $this->post(route('found-dogs.store'), $this->validFoundDogPayload());

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['instructions_accepted']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeSet(PostType $postType, Species $species, array $attributes = []): PetInstructionSet
    {
        $set = PetInstructionSet::factory()->create(array_merge([
            'post_type' => $postType,
            'species' => $species,
            'headline' => 'Antes de publicar',
        ], $attributes));

        $set->items()->create([
            'icon' => 'camera',
            'title' => 'Fotos reales de tu mascota',
            'body' => 'Nada de fotos bajadas de internet.',
            'position' => 1,
            'enabled' => true,
        ]);

        return $set->fresh();
    }

    private function acceptFor(User $user, PetInstructionSet $set): void
    {
        $set->acceptances()->create([
            'user_id' => $user->id,
            'revision' => $set->revision,
            'accepted_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validLostDogPayload(): array
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);

        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Labrador '.str()->random(5),
            'enabled' => true,
        ]);

        return [
            'event_id' => $eventId,
            'contact_name' => 'Juan Perez',
            'contact_phone' => '1234567890',
            'contact_phone_confirmation' => '1234567890',
            'contact_email' => 'juan@example.com',
            'contact_email_confirmation' => 'juan@example.com',
            'day' => (int) date('d'),
            'month' => (int) date('n'),
            'year' => (int) date('Y'),
            'pet_name' => 'Bobby',
            'pet_gender' => 'M',
            'pet_breed_id' => $breed->id,
            'pet_age_estimate' => 'A',
            'pet_size' => '3',
            'pet_coat_length' => '1',
            'pet_coat_color_1' => '#000000',
            'storytelling' => 'Se escapó del patio cuando entró el repartidor y salió corriendo hacia la avenida.',
            'collar' => 'N',
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'location_zone' => 'Centro',
            'location_postal_code' => '1900',
            'g-recaptcha-response' => 'test-token',
            'uploaded_photos' => $this->stageUploadedPhotos($eventId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validFoundDogPayload(): array
    {
        $payload = $this->validLostDogPayload();
        $payload['event_id'] = date('Ymd').'-FD-'.str()->random(20);
        $payload['uploaded_photos'] = $this->stageUploadedPhotos($payload['event_id']);
        unset($payload['pet_name']);

        return $payload;
    }

    /**
     * @return array<int, string>
     */
    private function stageUploadedPhotos(string $eventId): array
    {
        return array_map(function () use ($eventId) {
            $name = 'photo_'.md5(uniqid((string) mt_rand(), true)).'.jpg';
            Storage::disk('public')->put('uploads/'.$eventId.'/'.$name, 'fake-image-'.$name);

            return $name;
        }, range(1, (int) config('biz.form_photos.min')));
    }
}
