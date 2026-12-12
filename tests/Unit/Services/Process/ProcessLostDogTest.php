<?php

namespace Tests\Unit\Services\Process;

use App\Actions\CreateSubscriptionPreapproval;
use App\Actions\FinalizePaymentPreference;
use App\Actions\GeoCodeLocation;
use App\Jobs\CompletePetAttributesJob;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Process\ProcessLostDog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ProcessLostDog::class)]
class ProcessLostDogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_generates_structured_data_from_form_submission_for_lost_dog(): void
    {
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);

        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);

        $this->app->bind(
            FinalizePaymentPreference::class,
            fn () => Mockery::mock(FinalizePaymentPreference::class)
                ->shouldReceive('prepareSelection')
                ->andReturn('#')
                ->getMock()
        );

        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $payload = '{"event_id":"20240131-LD-DRFa3iRgHcteyQ67L48z","contact_name":"Ana","contact_phone":"+5491155551234","contact_phone_confirmation":"+5491155551234","contact_email":null,"contact_email_confirmation":null,"pet_name":"toto","pet_breed":"caniche","pet_gender":"F","pet_age":"5","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"3","pet_colors":"negro, blanco","pet_remarks":null,"day":"5","month":"1","year":"2024","time":null,"location_state":"Buenos Aires","location_city":"berazategui","location_postal_code":"1883","location_zone":"el pato","location_street":"calle 14","location_number":"1234","location_extra":"esq calle 15","link_instagram":null,"link_facebook":null,"link_other":null,"photo-front":{}}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240131-LD-DRFa3iRgHcteyQ67L48z',
        ], [
            'type' => 'LD',
            'form_id' => 'lost-dog-v1',
            'payload' => $payload,
        ]);

        $processLostDog = resolve(ProcessLostDog::class);

        $processLostDog->execute($formSubmission);

        $reportable = $formSubmission->reportable;

        $pet = $reportable->petable;
        $location = $reportable->location;
        $contact = $reportable->contact;

        $this->assertInstanceOf(LostPet::class, $reportable);
        $this->assertInstanceOf(Pet::class, $pet);
        $this->assertInstanceOf(Location::class, $location);
        $this->assertInstanceOf(Contact::class, $contact);
    }

    public function test_it_queues_ai_attribute_completion_for_the_new_post(): void
    {
        Queue::fake();

        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $this->app->bind(
            FinalizePaymentPreference::class,
            fn () => Mockery::mock(FinalizePaymentPreference::class)
                ->shouldReceive('prepareSelection')
                ->andReturn('#')
                ->getMock()
        );

        $payload = '{"event_id":"20240131-LD-QueueAiAttributes01","contact_name":"Ana","contact_phone":"+5491155551234","contact_phone_confirmation":"+5491155551234","contact_email":null,"contact_email_confirmation":null,"pet_name":"toto","pet_breed":"caniche","pet_gender":"F","pet_age":"5","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"3","pet_colors":"negro, blanco","pet_remarks":null,"day":"5","month":"1","year":"2024","time":null,"location_state":"Buenos Aires","location_city":"berazategui","location_postal_code":"1883","location_zone":"el pato","location_street":"calle 14","location_number":"1234","location_extra":"esq calle 15","link_instagram":null,"link_facebook":null,"link_other":null,"photo-front":{}}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240131-LD-QueueAiAttributes01',
        ], [
            'type' => 'LD',
            'form_id' => 'lost-dog-v1',
            'payload' => $payload,
        ]);

        resolve(ProcessLostDog::class)->execute($formSubmission);

        $pet = $formSubmission->refresh()->reportable->petable;

        Queue::assertPushed(
            CompletePetAttributesJob::class,
            fn (CompletePetAttributesJob $job): bool => $job->pet->is($pet)
        );
    }

    public function test_it_does_not_queue_ai_attribute_completion_when_auto_mode_is_off(): void
    {
        config(['biz.pet_attributes.ai_auto' => false]);

        Queue::fake();

        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $this->app->bind(
            FinalizePaymentPreference::class,
            fn () => Mockery::mock(FinalizePaymentPreference::class)
                ->shouldReceive('prepareSelection')
                ->andReturn('#')
                ->getMock()
        );

        $payload = '{"event_id":"20240131-LD-QueueAiAttributes02","contact_name":"Ana","contact_phone":"+5491155551234","contact_phone_confirmation":"+5491155551234","contact_email":null,"contact_email_confirmation":null,"pet_name":"toto","pet_breed":"caniche","pet_gender":"F","pet_age":"5","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"3","pet_colors":"negro, blanco","pet_remarks":null,"day":"5","month":"1","year":"2024","time":null,"location_state":"Buenos Aires","location_city":"berazategui","location_postal_code":"1883","location_zone":"el pato","location_street":"calle 14","location_number":"1234","location_extra":"esq calle 15","link_instagram":null,"link_facebook":null,"link_other":null,"photo-front":{}}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240131-LD-QueueAiAttributes02',
        ], [
            'type' => 'LD',
            'form_id' => 'lost-dog-v1',
            'payload' => $payload,
        ]);

        resolve(ProcessLostDog::class)->execute($formSubmission);

        Queue::assertNotPushed(CompletePetAttributesJob::class);
    }

    public function test_it_handles_geocoding_response_with_empty_types_array(): void
    {
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);

        // Simulate a geocoding response with address components having empty types arrays
        $geocodingResponse = [
            'lat' => -34.7577,
            'lng' => -58.2096,
            'accuracy' => 'ROOFTOP',
            'formatted_address' => 'Calle 14 1234, B1883 El Pato, Provincia de Buenos Aires, Argentina',
            'address_components' => [
                (object) [
                    'long_name' => '1234',
                    'short_name' => '1234',
                    'types' => ['street_number'],
                ],
                (object) [
                    'long_name' => 'Calle 14',
                    'short_name' => 'Calle 14',
                    'types' => [],  // Empty types array - this should not cause an error
                ],
                (object) [
                    'long_name' => '1883',
                    'short_name' => '1883',
                    'types' => ['postal_code'],
                ],
            ],
        ];

        $mockGeoCodeLocation->shouldReceive('execute')->andReturn($geocodingResponse);

        $this->app->bind(
            FinalizePaymentPreference::class,
            fn () => Mockery::mock(FinalizePaymentPreference::class)
                ->shouldReceive('prepareSelection')
                ->andReturn('#')
                ->getMock()
        );

        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $payload = '{"event_id":"20251225-LD-gi71DMf9E5dLlY2rbTQi","contact_name":"Test User","contact_phone":"+5491155551234","contact_phone_confirmation":"+5491155551234","contact_email":null,"contact_email_confirmation":null,"pet_name":"Firulais","pet_breed":"mestizo","pet_gender":"M","pet_age":"3","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"2","pet_colors":"marron","pet_remarks":null,"day":"21","month":"12","year":"2025","time":null,"location_state":"San Juan","location_city":"Pocito","location_postal_code":null,"location_zone":"Barrio olivares del sur","location_street":null,"location_number":null,"location_extra":null,"link_instagram":null,"link_facebook":null,"link_other":null,"photo-front":{}}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20251225-LD-gi71DMf9E5dLlY2rbTQi',
        ], [
            'type' => 'LD',
            'form_id' => 'lost-dog-v1',
            'payload' => $payload,
        ]);

        $processLostDog = resolve(ProcessLostDog::class);

        // This should not throw "Undefined array key 0" error
        $processLostDog->execute($formSubmission);

        $reportable = $formSubmission->reportable;

        $location = $reportable->location;

        $this->assertInstanceOf(LostPet::class, $reportable);
        $this->assertInstanceOf(Location::class, $location);
        $this->assertEquals('1883', $location->postal_code);
        $this->assertEquals(-34.7577, $location->lat);
        $this->assertEquals(-58.2096, $location->lng);
    }

    public function test_it_stores_reserved_details_from_form_submission(): void
    {
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);

        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);

        $this->app->bind(
            FinalizePaymentPreference::class,
            fn () => Mockery::mock(FinalizePaymentPreference::class)
                ->shouldReceive('prepareSelection')
                ->andReturn('#')
                ->getMock()
        );

        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        $secretInfo = 'Tiene una cicatriz oculta en la pata trasera izquierda';
        $payload = json_encode([
            'event_id' => '20260129-LD-reservedDetailsTest',
            'contact_name' => 'Test User',
            'contact_phone' => '+5491155551234',
            'contact_phone_confirmation' => '+5491155551234',
            'contact_email' => null,
            'contact_email_confirmation' => null,
            'pet_name' => 'Max',
            'pet_breed' => 'labrador',
            'pet_gender' => 'M',
            'pet_age' => '2',
            'pet_age_unit' => 'Y',
            'pet_age_estimate' => 'A',
            'pet_size' => '4',
            'pet_colors' => 'dorado',
            'pet_remarks' => null,
            'day' => '15',
            'month' => '1',
            'year' => '2026',
            'time' => null,
            'location_state' => 'Buenos Aires',
            'location_city' => 'CABA',
            'location_postal_code' => '1425',
            'location_zone' => 'Palermo',
            'location_street' => 'Honduras',
            'location_number' => '4000',
            'location_extra' => null,
            'link_instagram' => null,
            'link_facebook' => null,
            'link_other' => null,
            'storytelling' => 'Se escapó por la puerta abierta',
            'reserved_details' => $secretInfo,
            'photo-front' => [],
        ]);

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20260129-LD-reservedDetailsTest',
        ], [
            'type' => 'LD',
            'form_id' => 'lost-dog-v1',
            'payload' => $payload,
        ]);

        $processLostDog = resolve(ProcessLostDog::class);

        $processLostDog->execute($formSubmission);

        $reportable = $formSubmission->refresh()->reportable;

        $this->assertInstanceOf(LostPet::class, $reportable);
        $this->assertEquals($secretInfo, $reportable->reserved_details);
        $this->assertEquals('Se escapó por la puerta abierta', $reportable->storytelling);
    }

    public function test_it_attaches_staged_photos_to_pet_photos_collection_in_order(): void
    {
        config(['media-library.disk_name' => 'public']);
        Storage::fake('public');

        $this->app->bind(
            FinalizePaymentPreference::class,
            fn () => Mockery::mock(FinalizePaymentPreference::class)
                ->shouldReceive('prepareSelection')->andReturn('#')->getMock()
        );
        $this->app->instance(
            GeoCodeLocation::class,
            Mockery::mock(GeoCodeLocation::class)->shouldReceive('execute')->andReturn([])->getMock()
        );

        $eventId = '20260214-LD-stagedPhotosTest123';

        $photos = [];
        foreach (range(1, 3) as $i) {
            $name = 'photo_'.str_pad((string) $i, 32, 'a', STR_PAD_LEFT).'.jpg';
            $bytes = (string) UploadedFile::fake()->image("p{$i}.jpg", 400, 400)->get();
            Storage::disk('public')->put('uploads/'.$eventId.'/'.$name, $bytes);
            $photos[] = $name;
        }

        $payload = json_encode([
            'event_id' => $eventId,
            'contact_name' => 'Test User',
            'contact_phone' => '+5491100000000',
            'contact_phone_confirmation' => '+5491100000000',
            'contact_email' => null,
            'contact_email_confirmation' => null,
            'pet_name' => 'Pluto',
            'pet_breed' => 'mestizo',
            'pet_gender' => 'M',
            'pet_age_estimate' => 'A',
            'pet_size' => '3',
            'pet_colors' => 'marron',
            'day' => '10',
            'month' => '2',
            'year' => '2026',
            'location_state' => 'Buenos Aires',
            'location_city' => 'CABA',
            'location_postal_code' => '1425',
            'location_zone' => 'Palermo',
            'location_street' => 'Honduras',
            'location_number' => '4000',
            'location_extra' => null,
            'link_instagram' => null,
            'link_facebook' => null,
            'link_other' => null,
            'uploaded_photos' => $photos,
        ]);

        $formSubmission = FormSubmission::updateOrCreate(
            ['event_id' => $eventId],
            ['type' => 'LD', 'form_id' => 'lost-dog-v1', 'payload' => $payload]
        );

        resolve(ProcessLostDog::class)->execute($formSubmission);

        $pet = $formSubmission->refresh()->reportable->petable;

        $this->assertCount(3, $pet->getMedia('photos'));

        $orders = $pet->getMedia('photos')->pluck('custom_properties.order')->all();
        $this->assertEquals([1, 2, 3], array_values(array_filter($orders, fn ($o) => $o !== null)));
    }

    public function test_a_submission_that_asked_for_a_subscription_is_published_for_free_instead(): void
    {
        $mockGeoCodeLocation = Mockery::mock(GeoCodeLocation::class);
        $mockGeoCodeLocation->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $mockGeoCodeLocation);

        Queue::fake();

        $mockSubscription = Mockery::mock(CreateSubscriptionPreapproval::class);
        $mockSubscription->shouldNotReceive('execute');
        $mockSubscription->shouldNotReceive('prepareAndSave');
        $this->app->instance(CreateSubscriptionPreapproval::class, $mockSubscription);

        $payload = json_encode([
            'event_id' => '20260415-LD-subscriptionRouteT',
            'contact_name' => 'Test User',
            'contact_phone' => '+5491155551234',
            'contact_phone_confirmation' => '+5491155551234',
            'contact_email' => null,
            'contact_email_confirmation' => null,
            'pet_name' => 'Luna',
            'pet_breed' => 'mestizo',
            'pet_gender' => 'F',
            'pet_age_estimate' => 'A',
            'pet_size' => '2',
            'pet_colors' => 'negro',
            'day' => '14',
            'month' => '4',
            'year' => '2026',
            'location_state' => 'Buenos Aires',
            'location_city' => 'CABA',
            'location_postal_code' => '1425',
            'location_zone' => 'Palermo',
            'location_street' => 'Honduras',
            'location_number' => '4000',
            'location_extra' => null,
            'link_instagram' => null,
            'link_facebook' => null,
            'link_other' => null,
            'payment_plan' => 'subscription',
        ]);

        $formSubmission = FormSubmission::updateOrCreate(
            ['event_id' => '20260415-LD-subscriptionRouteT'],
            ['type' => 'LD', 'form_id' => 'lost-dog-v1', 'payload' => $payload]
        );

        resolve(ProcessLostDog::class)->execute($formSubmission);

        $post = $formSubmission->refresh()->reportable;
        $this->assertInstanceOf(LostPet::class, $post);
        $this->assertSame('F', $post->plan);
        $this->assertSame(0, $post->contribution_amount);
        $this->assertNotNull($post->paid_at);
        $this->assertNotNull($post->published_at);
        $this->assertFalse($post->isPendingPayment());
        $this->assertTrue($post->isLive());
        $this->assertTrue($post->hasEmailEssentials());
        $this->assertNull($post->mp_preapproval_id);
    }
}
