<?php

namespace Tests\Unit\Services\Process;

use App\Actions\GeoCodeLocation;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\Pet;
use App\Services\Process\ProcessFoundDog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ProcessFoundDog::class)]
class ProcessFoundDogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_generates_structured_data_from_form_submission_for_found_dog(): void
    {
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);

        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);

        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $payload = '{"event_id":"20240131-LD-DRFa3iRgHcteyQ67L48z","contact_name":"Ana","contact_phone":"+5491155551234","contact_phone_confirmation":"+5491155551234","contact_email":null,"contact_email_confirmation":null,"pet_name":"toto","pet_breed":"caniche","pet_gender":"F","pet_age":"5","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"3","pet_colors":"negro, blanco","pet_remarks":null,"day":"5","month":"1","year":"2024","time":null,"location_state":"Buenos Aires","location_city":"berazategui","location_postal_code":"1883","location_zone":"el pato","location_street":"calle 14","location_number":"1234","location_extra":"esq calle 15","link_instagram":null,"link_facebook":null,"link_other":null,"photo-front":{}}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240131-LD-DRFa3iRgHcteyQ67L48z',
        ], [
            'type' => 'FD',
            'form_id' => 'found-dog-v1',
            'payload' => $payload,
        ]);

        $processFoundDog = resolve(ProcessFoundDog::class);

        $processFoundDog->execute($formSubmission);

        $reportable = $formSubmission->reportable;

        $pet = $reportable->petable;
        $location = $reportable->location;
        $contact = $reportable->contact;

        $this->assertInstanceOf(FoundPet::class, $reportable);
        $this->assertInstanceOf(Pet::class, $pet);
        $this->assertInstanceOf(Location::class, $location);
        $this->assertInstanceOf(Contact::class, $contact);
    }

    public function test_it_stores_reserved_details_from_form_submission(): void
    {
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);

        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);

        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $secretInfo = 'Tiene una mancha en el vientre que no se ve en las fotos';
        $payload = json_encode([
            'event_id' => '20260129-FD-reservedDetailsTest',
            'contact_name' => 'Test User',
            'contact_phone' => '+5491155551234',
            'contact_phone_confirmation' => '+5491155551234',
            'contact_email' => null,
            'contact_email_confirmation' => null,
            'pet_name' => null,
            'pet_breed' => 'mestizo',
            'pet_gender' => 'F',
            'pet_age' => '1',
            'pet_age_unit' => 'Y',
            'pet_age_estimate' => 'Y',
            'pet_size' => '2',
            'pet_colors' => 'blanco y negro',
            'pet_remarks' => null,
            'day' => '20',
            'month' => '1',
            'year' => '2026',
            'time' => null,
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'location_postal_code' => '1900',
            'location_zone' => 'Centro',
            'location_street' => 'Calle 7',
            'location_number' => '800',
            'location_extra' => null,
            'link_instagram' => null,
            'link_facebook' => null,
            'link_other' => null,
            'storytelling' => 'Lo encontré vagando por la calle',
            'reserved_details' => $secretInfo,
            'photo-front' => [],
        ]);

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20260129-FD-reservedDetailsTest',
        ], [
            'type' => 'FD',
            'form_id' => 'found-dog-v1',
            'payload' => $payload,
        ]);

        $processFoundDog = resolve(ProcessFoundDog::class);

        $processFoundDog->execute($formSubmission);

        $reportable = $formSubmission->refresh()->reportable;

        $this->assertInstanceOf(FoundPet::class, $reportable);
        $this->assertEquals($secretInfo, $reportable->reserved_details);
        $this->assertEquals('Lo encontré vagando por la calle', $reportable->storytelling);
    }
}
