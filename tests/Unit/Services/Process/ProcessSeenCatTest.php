<?php

namespace Tests\Unit\Services\Process;

use App\Actions\GeoCodeLocation;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\Location;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Process\ProcessSeenCat;
use App\Utils\Enums\InboxChoice;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(\App\Services\Process\ProcessSeenCat::class)]
class ProcessSeenCatTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_generates_structured_data_from_form_submission_for_seen_cat(): void
    {
        // Mock the GeoCodeLocation action to prevent actual API calls
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        // Create a realistic payload for a seen cat report
        $payload = '{"event_id":"20240220-SC-CaTtEsTaBcDeFgHiJkLm","contact_name":"Laura Fernández","contact_phone":"+5491167890123","contact_phone_confirmation":"+5491167890123","contact_email":"laura@example.com","contact_email_confirmation":"laura@example.com","pet_name":"Mishi","pet_breed":"persa","pet_gender":"F","pet_age":"2","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"2","pet_colors":"blanco, gris","pet_remarks":"Collar con cascabel","day":"15","month":"2","year":"2024","time":"10:30","location_state":"Buenos Aires","location_city":"Vicente López","location_postal_code":"1638","location_zone":"Centro","location_street":"Maipú","location_number":"1200","location_extra":"Esquina con Alsina","privacy_level":"1","link_instagram":"https://instagram.com/laura","link_facebook":null,"link_other":null}';

        // Create the form submission
        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240220-SC-CaTtEsTaBcDeFgHiJkLm',
        ], [
            'type' => 'SC',
            'form_id' => 'seen-cat-v1',
            'payload' => $payload,
        ]);

        // Resolve and execute the processor
        $processSeenCat = resolve(ProcessSeenCat::class);
        $processSeenCat->execute($formSubmission);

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
        $this->assertEquals('20240220-SC-CaTtEsTaBcDeFgHiJkLm', $reportable->token);
        $this->assertEquals(Species::CAT->value, $reportable->species);
        $this->assertEquals('Mishi', $reportable->pet_name);
        $this->assertEquals('F', $reportable->gender);
        $this->assertEquals(InboxChoice::YES->value, $reportable->inbox_choice);
        $this->assertNotNull($reportable->seen_at);
        $this->assertEquals('2024-02-15', $reportable->seen_at->format('Y-m-d'));

        // Assert Pet characteristics were created with CAT species
        $this->assertEquals(Species::CAT->value, $pet->species);
        $this->assertEquals('persa', $pet->breed);
        $this->assertEquals('blanco, gris', $pet->colors);
        $this->assertEquals('2', $pet->size);

        // Assert Contact was created correctly
        $this->assertEquals('Laura Fernández', $contact->firstname);
        $this->assertEquals('+5491167890123', $contact->mobile);
        $this->assertEquals('laura@example.com', $contact->email);

        // Assert Location was created correctly
        $this->assertEquals('Buenos Aires', $location->state);
        $this->assertEquals('Vicente López', $location->city);
        $this->assertEquals('1638', $location->postal_code);
        $this->assertEquals('Maipú', $location->street);
        $this->assertEquals('1200', $location->number);

        // Assert the form submission is marked as processed
        $this->assertTrue($formSubmission->isProcessed());
    }

    public function test_it_handles_seen_dog_form_type(): void
    {
        // Mock the GeoCodeLocation action
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        // Create a payload for a seen dog report (SD type handled by ProcessSeenCat)
        $payload = '{"event_id":"20240221-SD-DoGtEsTaBcDeFgHiJkLm","contact_name":"Roberto Gómez","contact_phone":"+5491178901234","contact_phone_confirmation":"+5491178901234","contact_email":"roberto@example.com","contact_email_confirmation":"roberto@example.com","pet_name":"Toby","pet_breed":"beagle","pet_gender":"M","pet_age":"4","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"3","pet_colors":"tricolor","pet_remarks":null,"day":"20","month":"2","year":"2024","time":null,"location_state":"CABA","location_city":"Recoleta","location_postal_code":"C1425","location_zone":"Recoleta","location_street":"Junín","location_number":"1500","location_extra":"","privacy_level":"2","link_instagram":null,"link_facebook":null,"link_other":null}';

        // Create the form submission with 'SD' type
        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240221-SD-DoGtEsTaBcDeFgHiJkLm',
        ], [
            'type' => 'SD',
            'form_id' => 'seen-dog-v1',
            'payload' => $payload,
        ]);

        // Execute the processor
        $processSeenCat = resolve(ProcessSeenCat::class);
        $processSeenCat->execute($formSubmission);

        // Refresh and verify
        $formSubmission->refresh();
        $reportable = $formSubmission->reportable;

        // Assert SeenPet was created even for 'SD' type
        // Note: ProcessSeenCat still creates CAT species even for SD forms
        $this->assertInstanceOf(SeenPet::class, $reportable);
        $this->assertEquals('SD', $formSubmission->type);
        $this->assertEquals('Toby', $reportable->pet_name);
        $this->assertEquals('M', $reportable->gender);
        $this->assertEquals(Species::CAT->value, $reportable->species);
    }

    public function test_it_skips_processing_for_invalid_form_types(): void
    {
        // Mock the GeoCodeLocation action
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $payload = '{"event_id":"20240222-LD-InvalidCatType","contact_name":"Test User"}';

        // Create a form submission with an invalid type for this processor
        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240222-LD-InvalidCatType',
        ], [
            'type' => 'LD', // Lost Dog, not Seen Cat
            'form_id' => 'lost-dog-v1',
            'payload' => $payload,
        ]);

        // Execute the processor
        $processSeenCat = resolve(ProcessSeenCat::class);
        $processSeenCat->execute($formSubmission);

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
        $payload = '{"event_id":"20240223-SC-PrivacyCatTest123","contact_name":"Test User","contact_phone":"+5491123456789","contact_phone_confirmation":"+5491123456789","contact_email":"test@example.com","contact_email_confirmation":"test@example.com","pet_name":"Gatito","pet_breed":"común europeo","pet_gender":"M","pet_age":"1","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"2","pet_colors":"naranja","day":"23","month":"2","year":"2024","location_state":"Buenos Aires","location_city":"CABA","location_postal_code":"1000","location_zone":"Centro","location_street":"Corrientes","location_number":"2000","location_extra":"","privacy_level":"3","link_instagram":null,"link_facebook":null,"link_other":null}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240223-SC-PrivacyCatTest123',
        ], [
            'type' => 'SC',
            'form_id' => 'seen-cat-v1',
            'payload' => $payload,
        ]);

        $processSeenCat = resolve(ProcessSeenCat::class);
        $processSeenCat->execute($formSubmission);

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

        $payload = '{"event_id":"20240224-SC-ReprocessCatTest","contact_name":"Test Reprocess Cat","contact_phone":"+5491187654321","contact_phone_confirmation":"+5491187654321","contact_email":"reprocesscat@example.com","contact_email_confirmation":"reprocesscat@example.com","pet_name":"Minino","pet_breed":"angora","pet_gender":"F","pet_age":"3","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"2","pet_colors":"blanco","day":"24","month":"2","year":"2024","location_state":"Buenos Aires","location_city":"Quilmes","location_postal_code":"1878","location_zone":"Centro","location_street":"Rivadavia","location_number":"300","location_extra":"","privacy_level":"1","link_instagram":null,"link_facebook":null,"link_other":null}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240224-SC-ReprocessCatTest',
        ], [
            'type' => 'SC',
            'form_id' => 'seen-cat-v1',
            'payload' => $payload,
        ]);

        $processSeenCat = resolve(ProcessSeenCat::class);

        // First processing
        $processSeenCat->execute($formSubmission);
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
        $processSeenCat->execute($formSubmission);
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

    public function test_it_creates_cat_species_for_seen_cats(): void
    {
        // Mock the GeoCodeLocation action
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        // Create a payload for a cat with typical cat characteristics
        $payload = '{"event_id":"20240225-SC-CatSpeciesTest","contact_name":"Ana Silva","contact_phone":"+5491134567890","contact_phone_confirmation":"+5491134567890","contact_email":"ana@example.com","contact_email_confirmation":"ana@example.com","pet_name":"Pelusa","pet_breed":"siamés","pet_gender":"F","pet_age":"5","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"2","pet_colors":"crema, marrón","pet_remarks":"Ojos azules","day":"25","month":"2","year":"2024","location_state":"CABA","location_city":"Belgrano","location_postal_code":"C1428","location_zone":"Belgrano","location_street":"Cabildo","location_number":"3000","location_extra":"","privacy_level":"2","link_instagram":null,"link_facebook":null,"link_other":null}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240225-SC-CatSpeciesTest',
        ], [
            'type' => 'SC',
            'form_id' => 'seen-cat-v1',
            'payload' => $payload,
        ]);

        $processSeenCat = resolve(ProcessSeenCat::class);
        $processSeenCat->execute($formSubmission);

        $formSubmission->refresh();
        $reportable = $formSubmission->reportable;
        $pet = $reportable->petable;

        // Assert both SeenPet and Pet have CAT species
        $this->assertEquals(Species::CAT->value, $reportable->species);
        $this->assertEquals(Species::CAT->value, $pet->species);
        $this->assertEquals('siamés', $pet->breed);
        $this->assertEquals('Pelusa', $pet->name);
    }
}
