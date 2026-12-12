<?php

namespace Tests\Unit\Services\Process;

use App\Actions\GeoCodeLocation;
use App\Jobs\CompletePetAttributesJob;
use App\Jobs\ScanSightingsForPostJob;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\Location;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Process\ProcessSeenDog;
use App\Utils\Enums\InboxChoice;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ProcessSeenDog::class)]
class ProcessSeenDogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_generates_structured_data_from_form_submission_for_seen_dog(): void
    {
        // Mock the GeoCodeLocation action to prevent actual API calls
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        // Create a realistic payload for a seen dog report
        $payload = '{"event_id":"20240215-SD-XyZ9AbCdEfGhIjKlMnOp","contact_name":"María González","contact_phone":"+5491145678901","contact_phone_confirmation":"+5491145678901","contact_email":"maria@example.com","contact_email_confirmation":"maria@example.com","pet_name":"Luna","pet_breed":"labrador","pet_gender":"M","pet_age":"3","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"4","pet_colors":"dorado","pet_remarks":"Collar rojo con placa","day":"10","month":"2","year":"2024","time":"14:30","location_state":"Buenos Aires","location_city":"San Isidro","location_postal_code":"1642","location_zone":"Beccar","location_street":"Av. Centenario","location_number":"850","location_extra":"Cerca de la estación","privacy_level":"1","link_instagram":"https://instagram.com/maria","link_facebook":null,"link_other":null}';

        // Create the form submission
        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240215-SD-XyZ9AbCdEfGhIjKlMnOp',
        ], [
            'type' => 'SD',
            'form_id' => 'seen-dog-v1',
            'payload' => $payload,
        ]);

        // Resolve and execute the processor
        $processSeenDog = resolve(ProcessSeenDog::class);
        $processSeenDog->execute($formSubmission);

        // Refresh the form submission to get the updated relationships
        $formSubmission->refresh();

        // Get the created entities
        $reportable = $formSubmission->reportable;
        $pet = $reportable->petable;
        $location = $reportable->location;
        $contact = $reportable->contact;

        // Assert the correct model instances were created
        $this->assertInstanceOf(SeenPet::class, $reportable);
        $this->assertInstanceOf(Pet::class, $pet);
        $this->assertInstanceOf(Location::class, $location);
        $this->assertInstanceOf(Contact::class, $contact);

        // Assert SeenPet-specific fields
        $this->assertEquals('20240215-SD-XyZ9AbCdEfGhIjKlMnOp', $reportable->token);
        $this->assertEquals(Species::DOG->value, $reportable->species);
        $this->assertEquals('Luna', $reportable->pet_name);
        $this->assertEquals('M', $reportable->gender);
        $this->assertEquals(InboxChoice::YES->value, $reportable->inbox_choice);
        $this->assertNotNull($reportable->seen_at);
        $this->assertEquals('2024-02-10', $reportable->seen_at->format('Y-m-d'));

        // Assert Pet characteristics were created
        $this->assertEquals('labrador', $pet->breed);
        $this->assertEquals('dorado', $pet->colors);
        $this->assertEquals('4', $pet->size);

        // Assert Contact was created correctly
        $this->assertEquals('María González', $contact->firstname);
        $this->assertEquals('+5491145678901', $contact->mobile);
        $this->assertEquals('maria@example.com', $contact->email);

        // Assert Location was created correctly
        $this->assertEquals('Buenos Aires', $location->state);
        $this->assertEquals('San Isidro', $location->city);
        $this->assertEquals('1642', $location->postal_code);
        $this->assertEquals('Av. Centenario', $location->street);
        $this->assertEquals('850', $location->number);

        // Assert the form submission is marked as processed
        $this->assertTrue($formSubmission->isProcessed());
    }

    public function test_it_handles_seen_cat_form_type(): void
    {
        // Mock the GeoCodeLocation action
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        // Create a payload for a seen cat report
        $payload = '{"event_id":"20240216-SC-AbCdEfGhIjKlMnOpQrSt","contact_name":"Carlos Pérez","contact_phone":"+5491156789012","contact_phone_confirmation":"+5491156789012","contact_email":"carlos@example.com","contact_email_confirmation":"carlos@example.com","pet_name":"Michi","pet_breed":"siamés","pet_gender":"F","pet_age":"2","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"2","pet_colors":"crema, marrón","pet_remarks":null,"day":"15","month":"2","year":"2024","time":null,"location_state":"CABA","location_city":"Palermo","location_postal_code":"C1425","location_zone":"Palermo Soho","location_street":"Honduras","location_number":"5000","location_extra":"","privacy_level":"2","link_instagram":null,"link_facebook":null,"link_other":null}';

        // Create the form submission with 'SC' type
        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240216-SC-AbCdEfGhIjKlMnOpQrSt',
        ], [
            'type' => 'SC',
            'form_id' => 'seen-cat-v1',
            'payload' => $payload,
        ]);

        // Execute the processor
        $processSeenDog = resolve(ProcessSeenDog::class);
        $processSeenDog->execute($formSubmission);

        // Refresh and verify
        $formSubmission->refresh();
        $reportable = $formSubmission->reportable;

        // Assert SeenPet was created even for 'SC' type
        $this->assertInstanceOf(SeenPet::class, $reportable);
        $this->assertEquals('SC', $formSubmission->type);
        $this->assertEquals('Michi', $reportable->pet_name);
        $this->assertEquals('F', $reportable->gender);
    }

    public function test_it_skips_processing_for_invalid_form_types(): void
    {
        // Mock the GeoCodeLocation action
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $payload = '{"event_id":"20240217-LD-TestInvalidType","contact_name":"Test User"}';

        // Create a form submission with an invalid type for this processor
        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240217-LD-TestInvalidType',
        ], [
            'type' => 'LD', // Lost Dog, not Seen Dog
            'form_id' => 'lost-dog-v1',
            'payload' => $payload,
        ]);

        // Execute the processor
        $processSeenDog = resolve(ProcessSeenDog::class);
        $processSeenDog->execute($formSubmission);

        // Refresh and verify it was NOT processed
        $formSubmission->refresh();

        // Assert the form submission was not processed
        $this->assertFalse($formSubmission->isProcessed());
        $this->assertNull($formSubmission->reportable);
    }

    public function test_it_sets_privacy_level_correctly(): void
    {
        // Mock the GeoCodeLocation action
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        // Test with privacy level 3
        $payload = '{"event_id":"20240218-SD-PrivacyTest123456","contact_name":"Test User","contact_phone":"+5491112345678","contact_phone_confirmation":"+5491112345678","contact_email":"test@example.com","contact_email_confirmation":"test@example.com","pet_name":"Rex","pet_breed":"pastor alemán","pet_gender":"M","pet_age":"5","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"5","pet_colors":"negro, marrón","day":"18","month":"2","year":"2024","location_state":"Buenos Aires","location_city":"CABA","location_postal_code":"1000","location_zone":"Centro","location_street":"Corrientes","location_number":"1000","location_extra":"","privacy_level":"3","link_instagram":null,"link_facebook":null,"link_other":null}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240218-SD-PrivacyTest123456',
        ], [
            'type' => 'SD',
            'form_id' => 'seen-dog-v1',
            'payload' => $payload,
        ]);

        $processSeenDog = resolve(ProcessSeenDog::class);
        $processSeenDog->execute($formSubmission);

        $formSubmission->refresh();
        $reportable = $formSubmission->reportable;

        // Assert privacy level was set correctly
        $this->assertEquals(3, $reportable->privacy_level);
    }

    public function test_it_does_not_recreate_existing_entities_on_reprocessing(): void
    {
        // Mock the GeoCodeLocation action
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $payload = '{"event_id":"20240219-SD-ReprocessTest12345","contact_name":"Test Reprocess","contact_phone":"+5491198765432","contact_phone_confirmation":"+5491198765432","contact_email":"reprocess@example.com","contact_email_confirmation":"reprocess@example.com","pet_name":"Buddy","pet_breed":"golden retriever","pet_gender":"M","pet_age":"4","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"5","pet_colors":"dorado","day":"19","month":"2","year":"2024","location_state":"Buenos Aires","location_city":"La Plata","location_postal_code":"1900","location_zone":"Centro","location_street":"Calle 7","location_number":"800","location_extra":"","privacy_level":"1","link_instagram":null,"link_facebook":null,"link_other":null}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240219-SD-ReprocessTest12345',
        ], [
            'type' => 'SD',
            'form_id' => 'seen-dog-v1',
            'payload' => $payload,
        ]);

        $processSeenDog = resolve(ProcessSeenDog::class);

        // First processing
        $processSeenDog->execute($formSubmission);
        $formSubmission->refresh();

        $originalSeenPetId = $formSubmission->reportable->id;
        $originalPetId = $formSubmission->reportable->petable->id;
        $originalContactId = $formSubmission->reportable->contact->id;
        $originalLocationId = $formSubmission->reportable->location->id;

        // Count records before reprocessing
        $seenPetsCountBefore = SeenPet::count();
        $petsCountBefore = Pet::count();
        $contactsCountBefore = Contact::count();
        $locationsCountBefore = Location::count();

        // Reprocess the same form submission
        $processSeenDog->execute($formSubmission);
        $formSubmission->refresh();

        // Count records after reprocessing
        $seenPetsCountAfter = SeenPet::count();
        $petsCountAfter = Pet::count();
        $contactsCountAfter = Contact::count();
        $locationsCountAfter = Location::count();

        // Assert no new records were created
        $this->assertEquals($seenPetsCountBefore, $seenPetsCountAfter);
        $this->assertEquals($petsCountBefore, $petsCountAfter);
        $this->assertEquals($contactsCountBefore, $contactsCountAfter);
        $this->assertEquals($locationsCountBefore, $locationsCountAfter);

        // Assert the same IDs are still used
        $this->assertEquals($originalSeenPetId, $formSubmission->reportable->id);
        $this->assertEquals($originalPetId, $formSubmission->reportable->petable->id);
        $this->assertEquals($originalContactId, $formSubmission->reportable->contact->id);
        $this->assertEquals($originalLocationId, $formSubmission->reportable->location->id);
    }

    public function test_it_scans_sightings_right_away_when_ai_completion_is_off(): void
    {
        config(['biz.pet_attributes.ai_auto' => false]);

        Queue::fake();

        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $payload = '{"event_id":"20240215-SD-ScanWithoutAi0000001","contact_name":"María González","contact_phone":"+5491145678901","contact_phone_confirmation":"+5491145678901","contact_email":null,"contact_email_confirmation":null,"pet_name":null,"pet_breed":"labrador","pet_gender":"M","pet_age":"3","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"4","pet_colors":"dorado","pet_remarks":null,"day":"10","month":"2","year":"2024","time":"14:30","location_state":"Buenos Aires","location_city":"San Isidro","location_postal_code":"1642","location_zone":"Beccar","location_street":"Av. Centenario","location_number":"850","location_extra":null,"privacy_level":"1","link_instagram":null,"link_facebook":null,"link_other":null}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240215-SD-ScanWithoutAi0000001',
        ], [
            'type' => 'SD',
            'form_id' => 'seen-dog-v1',
            'payload' => $payload,
        ]);

        resolve(ProcessSeenDog::class)->execute($formSubmission);

        $seenPet = $formSubmission->fresh()->reportable;

        Queue::assertNotPushed(CompletePetAttributesJob::class);
        Queue::assertPushed(ScanSightingsForPostJob::class, fn (ScanSightingsForPostJob $job): bool => $job->post->is($seenPet));
    }
}
