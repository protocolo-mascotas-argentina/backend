<?php

namespace Tests\Feature;

use App\Http\Controllers\LostCatsController;
use App\Http\Controllers\LostDogsController;
use App\Models\Breed;
use App\Models\FormSubmission;
use App\Models\User;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(LostDogsController::class)]
#[CoversClass(LostCatsController::class)]
class LostPetFormSubmissionTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Disable recaptcha for testing
        $this->fakeRecaptcha();

        // Fake storage for file uploads
        Storage::fake('public');

        // Don't actually dispatch queue jobs in tests
        Queue::fake();

        // Publishing is restricted to verified accounts.
        $this->actingAs(User::factory()->create());
    }

    public function test_lost_dog_form_page_loads_successfully()
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertStatus(200);
        $response->assertViewIs('forms.lost.dogs.form');
        $response->assertViewHas(['eventId', 'breeds', 'coatColors', 'eyesColors', 'formConfig']);

        // Verify form config has correct species
        $formConfig = $response->viewData('formConfig');
        $this->assertEquals(Species::DOG, $formConfig['species']);
        $this->assertEquals('lostDogForm', $formConfig['formId']);
        $this->assertEquals('Canino Perdido', $formConfig['headline']);

        $this->assertContains($response->viewData('eventId'), session('form_event_ids', []));
    }

    /**
     * Photos used to open the wizard, and families read a finished upload as a
     * finished report and walked away. They are now the last thing asked.
     */
    public function test_lost_form_asks_for_photos_after_the_data(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertStatus(200);
        $response->assertSeeInOrder([
            "{ id: 'mascota'",
            "{ id: 'lugar'",
            "{ id: 'contacto'",
            "{ id: 'fotos'",
            "{ id: 'revisar'",
        ], false);
    }

    public function test_lost_form_asks_for_the_collar_outside_a_collapsed_block(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertStatus(200);
        $response->assertSee('¿Llevaba collar?', false);
        $response->assertSee("{ field: 'collar', rule: 'required'", false);
        $response->assertSee("{ field: 'idtag', rule: 'requiredIf', other: 'collar', equals: 'Y'", false);
    }

    /**
     * The story is what search groups read to know where to start, so it may
     * not sit collapsed behind an "Opcional" badge any more.
     */
    public function test_lost_form_shows_the_story_field_open_and_required(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertStatus(200);
        $response->assertSee('Contanos qué pasó', false);
        $response->assertSee('Ayudanos con estas preguntas', false);
        $response->assertSee('¿Se escapó de casa o se perdió en la calle?', false);
        $response->assertSee("{ field: 'storytelling', rule: 'min', length: ".config('biz.form_story.min'), false);
        $response->assertSee("{ label: 'Relato', step: 'lugar', field: 'storytelling'", false);
    }

    public function test_lost_dog_form_rejects_a_missing_story(): void
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);

        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Labrador',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = $this->stageUploadedPhotos($eventId);
        unset($formData['storytelling']);

        $response = $this->postJson(route('lost-dogs.store'), $formData);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('storytelling');
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_lost_dog_form_rejects_a_story_that_is_too_short(): void
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);

        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Labrador',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = $this->stageUploadedPhotos($eventId);
        $formData['storytelling'] = 'se perdio';

        $response = $this->postJson(route('lost-dogs.store'), $formData);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('storytelling');
    }

    public function test_lost_cat_form_rejects_a_missing_story(): void
    {
        $eventId = date('Ymd').'-LC-'.str()->random(20);

        $breed = Breed::create([
            'species' => Species::CAT->value,
            'name' => 'Siames',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostCatFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = $this->stageUploadedPhotos($eventId);
        unset($formData['storytelling']);

        $response = $this->postJson(route('lost-cats.store'), $formData);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('storytelling');
    }

    public function test_lost_cat_form_page_loads_successfully()
    {
        $response = $this->get(route('lost-cats.create'));

        $response->assertStatus(200);
        $response->assertViewIs('forms.lost.cats.form');
        $response->assertViewHas(['eventId', 'breeds', 'coatColors', 'eyesColors', 'formConfig']);

        // Verify form config has correct species
        $formConfig = $response->viewData('formConfig');
        $this->assertEquals(Species::CAT, $formConfig['species']);
        $this->assertEquals('lostCatForm', $formConfig['formId']);
        $this->assertEquals('Felino Perdido', $formConfig['headline']);

        $this->assertContains($response->viewData('eventId'), session('form_event_ids', []));
    }

    public function test_can_submit_lost_dog_form_with_valid_data()
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);

        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Labrador',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = $this->stageUploadedPhotos($eventId);

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'OK']);
        $response->assertJsonStructure(['status', 'redirect']);

        // Verify form submission was created
        $this->assertDatabaseHas('form_submissions', [
            'event_id' => $eventId,
            'type' => FormType::LOST_DOG->value,
        ]);

        // Verify the submission record exists
        $formSubmission = FormSubmission::where('event_id', $eventId)->first();
        $this->assertNotNull($formSubmission);
        $this->assertEquals(FormType::LOST_DOG->value, $formSubmission->type);
    }

    /**
     * Publishing needs a verified account, so its email is already known:
     * the form only asks for another one when the family wants it.
     */
    public function test_lost_form_offers_the_account_email_instead_of_asking_for_it(): void
    {
        $user = User::factory()->create(['email' => 'familia@example.com']);

        $response = $this->actingAs($user)->get(route('lost-dogs.create'));

        $response->assertStatus(200);
        $response->assertSee('Te vamos a escribir a <strong>familia@example.com</strong>', false);
        $response->assertSee('Usar otro email', false);
        $response->assertSee('value="familia@example.com"', false);
    }

    public function test_lost_dog_form_falls_back_to_the_account_email(): void
    {
        $user = User::factory()->create(['email' => 'familia@example.com']);
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create(['species' => Species::DOG->value, 'name' => 'Labrador', 'enabled' => true]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = $this->stageUploadedPhotos($eventId);
        unset($formData['contact_email'], $formData['contact_email_confirmation']);

        $response = $this->actingAs($user)->postJson(route('lost-dogs.store'), $formData);

        $response->assertStatus(200);
        $submission = FormSubmission::where('event_id', $eventId)->firstOrFail();
        $this->assertSame('familia@example.com', $submission->fromPayload('contact_email'));
    }

    public function test_lost_cat_form_keeps_another_email_the_family_typed(): void
    {
        $user = User::factory()->create(['email' => 'familia@example.com']);
        $eventId = date('Ymd').'-LC-'.str()->random(20);
        $breed = Breed::create(['species' => Species::CAT->value, 'name' => 'Siamés', 'enabled' => true]);

        $formData = $this->getValidLostCatFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = $this->stageUploadedPhotos($eventId);
        $formData['contact_email'] = 'otra@example.com';
        $formData['contact_email_confirmation'] = 'otra@example.com';

        $response = $this->actingAs($user)->postJson(route('lost-cats.store'), $formData);

        $response->assertStatus(200);
        $submission = FormSubmission::where('event_id', $eventId)->firstOrFail();
        $this->assertSame('otra@example.com', $submission->fromPayload('contact_email'));
    }

    public function test_lost_dog_form_still_rejects_mismatched_other_email(): void
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create(['species' => Species::DOG->value, 'name' => 'Labrador', 'enabled' => true]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = $this->stageUploadedPhotos($eventId);
        $formData['contact_email'] = 'otra@example.com';
        $formData['contact_email_confirmation'] = 'distinta@example.com';

        $this->postJson(route('lost-dogs.store'), $formData)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['contact_email']);
    }

    public function test_can_submit_lost_cat_form_with_valid_data()
    {
        $eventId = date('Ymd').'-LC-'.str()->random(20);

        $breed = Breed::create([
            'species' => Species::CAT->value,
            'name' => 'Test Cat Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostCatFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = $this->stageUploadedPhotos($eventId);

        $response = $this->post(route('lost-cats.store'), $formData);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'OK']);
        $response->assertJsonStructure(['status', 'redirect']);

        // Verify form submission was created
        $this->assertDatabaseHas('form_submissions', [
            'event_id' => $eventId,
            'type' => FormType::LOST_CAT->value,
        ]);

        // Verify the submission record exists
        $formSubmission = FormSubmission::where('event_id', $eventId)->first();
        $this->assertNotNull($formSubmission);
        $this->assertEquals(FormType::LOST_CAT->value, $formSubmission->type);
    }

    public function test_lost_dog_form_requires_required_fields()
    {
        $response = $this->post(route('lost-dogs.store'), []);

        $response->assertStatus(302); // Redirect back with errors
        $response->assertSessionHasErrors([
            'event_id',
            'contact_name',
            'contact_phone',
            'pet_name',
            'pet_gender',
            'uploaded_photos',
        ]);
        $response->assertSessionDoesntHaveErrors('contact_email');
    }

    public function test_lost_cat_form_requires_required_fields()
    {
        $response = $this->post(route('lost-cats.store'), []);

        $response->assertStatus(302); // Redirect back with errors
        $response->assertSessionHasErrors([
            'event_id',
            'contact_name',
            'contact_phone',
            'pet_name',
            'pet_gender',
            'uploaded_photos',
        ]);
        $response->assertSessionDoesntHaveErrors('contact_email');
    }

    public function test_lost_dog_form_validates_uploaded_photo_name_format()
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Test Dog Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = ['invalid-name.jpg'];

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['uploaded_photos.0']);
    }

    public function test_lost_dog_form_rejects_a_single_photo(): void
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Test Dog Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = [$this->stageUploadedPhoto($eventId)];

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['uploaded_photos']);
    }

    public function test_lost_dog_form_rejects_one_photo_short_of_the_minimum(): void
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Test Dog Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = array_map(
            fn () => $this->stageUploadedPhoto($eventId),
            range(1, (int) config('biz.form_photos.min') - 1)
        );

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['uploaded_photos']);
    }

    public function test_lost_dog_form_rejects_the_same_photo_listed_twice(): void
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Test Dog Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $photos = $this->stageUploadedPhotos($eventId);
        $photos[count($photos) - 1] = $photos[0];
        $formData['uploaded_photos'] = $photos;

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['uploaded_photos.'.(count($photos) - 1)]);
    }

    public function test_lost_dog_form_rejects_two_staged_files_with_the_same_content(): void
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Test Dog Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $photos = $this->stageUploadedPhotos($eventId);
        $disk = Storage::disk('public');
        $disk->put('uploads/'.$eventId.'/'.$photos[1], $disk->get('uploads/'.$eventId.'/'.$photos[0]));
        $formData['uploaded_photos'] = $photos;

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['uploaded_photos' => 'Subiste la misma foto más de una vez. Cada foto tiene que ser distinta.']);
    }

    public function test_lost_dog_form_rejects_more_photos_than_the_maximum(): void
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Test Dog Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = array_map(
            fn () => $this->stageUploadedPhoto($eventId),
            range(1, (int) config('biz.form_photos.max') + 1)
        );

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['uploaded_photos']);
    }

    public function test_lost_dog_form_validates_uploaded_photo_exists_in_staging(): void
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Test Dog Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['uploaded_photos'] = ['photo_'.md5('missing').'.jpg'];

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['uploaded_photos']);
    }

    public function test_lost_dog_form_validates_date_not_in_future()
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Test Dog Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);

        // Set future date
        $formData['day'] = date('d', strtotime('+1 day'));
        $formData['month'] = date('n', strtotime('+1 day'));
        $formData['year'] = date('Y', strtotime('+1 day'));

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['date']);
    }

    public function test_lost_dog_form_validates_gender()
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Test Dog Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['pet_gender'] = 'X'; // Invalid gender

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['pet_gender']);
    }

    public function test_lost_dog_form_validates_email_format()
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);
        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Test Dog Breed',
            'enabled' => true,
        ]);

        $formData = $this->getValidLostDogFormData($eventId, $breed->id);
        $formData['contact_email'] = 'invalid-email';
        $formData['contact_email_confirmation'] = 'invalid-email';

        $response = $this->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['contact_email']);
    }

    /**
     * Helper method to generate valid lost dog form data
     */
    protected function getValidLostDogFormData(string $eventId, int $breedId): array
    {
        return [
            'event_id' => $eventId,
            'contact_name' => 'Juan Perez',
            'contact_phone' => '1234567890',
            'contact_phone_confirmation' => '1234567890',
            'contact_email' => 'juan@example.com',
            'contact_email_confirmation' => 'juan@example.com',
            'contact_instagram' => '@juanperez',
            'day' => (int) date('d'),
            'month' => (int) date('n'),
            'year' => (int) date('Y'),
            'time' => '14:30',
            'pet_name' => 'Bobby',
            'pet_gender' => 'M',
            'pet_neutered' => 'Y',
            'pet_breed_id' => $breedId,
            'pet_age_estimate' => 'A',
            'pet_size' => '3',
            'pet_coat_length' => '1',
            'pet_coat_color_1' => '#000000',
            'pet_coat_color_2' => '#FFFFFF',
            'pet_eyes_color' => '#8B4513',
            'pet_remarks' => 'Tiene una mancha blanca en el pecho',
            'storytelling' => 'Se escapó del patio cuando entró el repartidor y salió corriendo hacia la avenida.',
            'collar' => 'N',
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'location_zone' => 'Centro',
            'location_street' => 'Calle 50',
            'location_number' => 123,
            'location_extra' => 'Entre 1 y 2',
            'location_postal_code' => '1900',
            'g-recaptcha-response' => 'test-token',
        ];
    }

    /**
     * Helper method to generate valid lost cat form data
     */
    protected function getValidLostCatFormData(string $eventId, int $breedId): array
    {
        return [
            'event_id' => $eventId,
            'contact_name' => 'Maria Garcia',
            'contact_phone' => '0987654321',
            'contact_phone_confirmation' => '0987654321',
            'contact_email' => 'maria@example.com',
            'contact_email_confirmation' => 'maria@example.com',
            'contact_instagram' => '@mariagarcia',
            'day' => (int) date('d'),
            'month' => (int) date('n'),
            'year' => (int) date('Y'),
            'time' => '10:00',
            'pet_name' => 'Michi',
            'pet_gender' => 'F',
            'pet_neutered' => 'Y',
            'pet_breed_id' => $breedId,
            'pet_age_estimate' => 'Y',
            'pet_size' => '2',
            'pet_coat_length' => '2',
            'pet_coat_color_1' => '#FFA500',
            'pet_coat_color_2' => '#FFFFFF',
            'pet_eyes_color' => '#00FF00',
            'pet_remarks' => 'Tiene collar verde con cascabel',
            'storytelling' => 'Se asustó con la pirotecnia de la noche y saltó por la ventana del balcón.',
            'collar' => 'Y',
            'collar_color' => '#00FF00',
            'collar_description' => 'Collar verde con cascabel',
            'idtag' => 'N',
            'location_state' => 'Córdoba',
            'location_city' => 'Córdoba',
            'location_zone' => 'Nueva Córdoba',
            'location_street' => 'Av. Hipólito Yrigoyen',
            'location_number' => 456,
            'location_extra' => 'Esquina Ituzaingó',
            'location_postal_code' => '5000',
            'g-recaptcha-response' => 'test-token',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function stageUploadedPhotos(string $eventId): array
    {
        return array_map(
            fn () => $this->stageUploadedPhoto($eventId),
            range(1, (int) config('biz.form_photos.min'))
        );
    }

    private function stageUploadedPhoto(string $eventId): string
    {
        $name = 'photo_'.md5(uniqid((string) mt_rand(), true)).'.jpg';
        Storage::disk('public')->put('uploads/'.$eventId.'/'.$name, 'fake-image-'.$name);

        return $name;
    }
}
