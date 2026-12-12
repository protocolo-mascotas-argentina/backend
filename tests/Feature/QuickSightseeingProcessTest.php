<?php

namespace Tests\Feature;

use App\Actions\GeoCodeAddressString;
use App\Actions\ReverseGeoCodeCoordinates;
use App\Http\Controllers\Admin\QuickSightseeingProcessController;
use App\Jobs\ProcessQuickSightseeingJob;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\HuellarService;
use App\Services\QuickSightseeingProcessorService;
use App\Utils\Enums\Collar;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(QuickSightseeingProcessController::class)]
#[CoversClass(QuickSightseeingProcessorService::class)]
class QuickSightseeingProcessTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array{success: bool, data: array<string, mixed>, error: null} */
    private array $sampleHuellarData;

    protected function setUp(): void
    {
        parent::setUp();

        // Huellar API response (wrapped in 'data' as per contract)
        $this->sampleHuellarData = [
            'data' => [
                'id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
                'species' => 'D',
                'gender' => 'M',
                'age_estimate' => 'A',
                'size' => 3,
                'coat_colors' => ['black', 'white'],
                'coat_length' => 2,
                'coat_type' => 'Smooth',
                'eyes_color' => 'deep_brown',
                'distinctive_characteristics' => ['White chest patch'],
                'photo_urls' => [],
                'notes' => null,
                'natural_description' => 'Perro negro y blanco, pelaje liso.',
                'tail_length' => 1,
                'collar' => 'Yes',
                'collar_color' => 'red',
                'collar_description' => 'Collar rojo de tela.',
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function createAdmin(): User
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        return $admin;
    }

    private function createQsWithHuellarData(?array $huellarData = null): array
    {
        $formSubmission = FormSubmission::factory()->create(['type' => 'QS']);
        $quickSightseeing = QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'huellar_details' => $huellarData ?? $this->sampleHuellarData,
            'gps_latitude' => -34.6037,
            'gps_longitude' => -58.3816,
        ]);

        return compact('formSubmission', 'quickSightseeing');
    }

    // -------------------------------------------------------------------------
    // Controller: authorization
    // -------------------------------------------------------------------------

    public function test_regular_user_cannot_trigger_process(): void
    {
        Queue::fake();

        ['formSubmission' => $fs] = $this->createQsWithHuellarData();
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('admin.quick-sightings.process', $fs));

        $response->assertForbidden();
        Queue::assertNothingPushed();
    }

    public function test_guest_cannot_trigger_process(): void
    {
        Queue::fake();

        ['formSubmission' => $fs] = $this->createQsWithHuellarData();

        $this->post(route('admin.quick-sightings.process', $fs))->assertRedirect();
        Queue::assertNothingPushed();
    }

    // -------------------------------------------------------------------------
    // Controller: guard conditions
    // -------------------------------------------------------------------------

    public function test_returns_error_when_no_quick_sightseeing_exists(): void
    {
        Queue::fake();

        $formSubmission = FormSubmission::factory()->create(['type' => 'QS']);
        // No QuickSightseeing created
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('admin.quick-sightings.process', $formSubmission));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        Queue::assertNothingPushed();
    }

    public function test_returns_error_when_already_linked(): void
    {
        Queue::fake();

        ['formSubmission' => $fs, 'quickSightseeing' => $qs] = $this->createQsWithHuellarData();
        $lostPet = LostPet::factory()->create();
        $qs->update([
            'linked_post_id' => $lostPet->id,
            'linked_post_type' => LostPet::class,
        ]);
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('admin.quick-sightings.process', $fs));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        Queue::assertNothingPushed();
    }

    public function test_admin_can_dispatch_job_when_linked_seen_pet_exists(): void
    {
        Queue::fake();

        ['formSubmission' => $fs, 'quickSightseeing' => $qs] = $this->createQsWithHuellarData();
        $seenPet = SeenPet::factory()->create();
        $qs->update([
            'linked_post_id' => $seenPet->id,
            'linked_post_type' => SeenPet::class,
        ]);
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('admin.quick-sightings.process', $fs));

        $response->assertRedirect();
        $response->assertSessionHas('status');
        Queue::assertPushed(ProcessQuickSightseeingJob::class);
    }

    public function test_returns_error_when_huellar_details_missing(): void
    {
        Queue::fake();

        $formSubmission = FormSubmission::factory()->create(['type' => 'QS']);
        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'huellar_details' => null,
        ]);
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('admin.quick-sightings.process', $formSubmission));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        Queue::assertNothingPushed();
    }

    // -------------------------------------------------------------------------
    // Controller: happy path — dispatches job
    // -------------------------------------------------------------------------

    public function test_admin_dispatches_job_when_valid(): void
    {
        Queue::fake();

        ['formSubmission' => $fs] = $this->createQsWithHuellarData();
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('admin.quick-sightings.process', $fs));

        $response->assertRedirect();
        $response->assertSessionHas('status');
        Queue::assertPushed(ProcessQuickSightseeingJob::class);
    }

    public function test_activity_log_recorded_on_dispatch(): void
    {
        Queue::fake();

        ['formSubmission' => $fs, 'quickSightseeing' => $qs] = $this->createQsWithHuellarData();
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.quick-sightings.process', $fs));

        $activity = Activity::where('subject_type', QuickSightseeing::class)
            ->where('subject_id', $qs->id)
            ->where('causer_id', $admin->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertStringContainsString('procesamiento', $activity->description);
    }

    // -------------------------------------------------------------------------
    // Processor service: full pipeline
    // -------------------------------------------------------------------------

    public function test_processor_creates_seen_pet_from_quick_sightseeing(): void
    {
        ['formSubmission' => $fs, 'quickSightseeing' => $qs] = $this->createQsWithHuellarData();
        $admin = $this->createAdmin();

        $processor = app(QuickSightseeingProcessorService::class);
        $this->actingAs($admin);

        $seenPet = $processor->process($qs);

        $this->assertInstanceOf(SeenPet::class, $seenPet);
        $this->assertNotNull($seenPet->id);
        $this->assertDatabaseHas('seen_pets', ['id' => $seenPet->id]);
    }

    public function test_processor_creates_associated_pet_with_huellar_data(): void
    {
        ['quickSightseeing' => $qs] = $this->createQsWithHuellarData();
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $processor = app(QuickSightseeingProcessorService::class);
        $seenPet = $processor->process($qs);

        $pet = $seenPet->petable;
        $this->assertInstanceOf(Pet::class, $pet);
        $this->assertSame('D', $pet->species);
        $this->assertSame('M', $pet->gender);
        $this->assertSame(3, $pet->size);
        $this->assertSame(2, $pet->coat_length);
        $this->assertSame('#000000', $pet->coat_color_1); // black
        $this->assertSame('#FFFFFF', $pet->coat_color_2); // white
        $this->assertSame('#5A3C28', $pet->eyes_color);   // deep_brown
        $this->assertSame('#FF0000', $pet->collar_color); // red
        $this->assertSame('Y', $pet->collar);
        $this->assertSame('Collar rojo de tela.', $pet->collar_description);
        $this->assertSame(1, $pet->tail_length);
        $this->assertSame('Perro negro y blanco, pelaje liso.', $pet->description);
    }

    public function test_processor_creates_location_from_gps(): void
    {
        ['quickSightseeing' => $qs] = $this->createQsWithHuellarData();
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $processor = app(QuickSightseeingProcessorService::class);
        $seenPet = $processor->process($qs);

        $location = $seenPet->location;
        $this->assertInstanceOf(Location::class, $location);
        $this->assertSame('-34.60370000', $location->lat);
        $this->assertSame('-58.38160000', $location->lng);
    }

    public function test_processor_creates_contact_from_user(): void
    {
        $user = User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']);
        $formSubmission = FormSubmission::factory()->create(['type' => 'QS', 'user_id' => $user->id]);
        $qs = QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'huellar_details' => $this->sampleHuellarData,
            'gps_latitude' => -34.6037,
            'gps_longitude' => -58.3816,
            'user_id' => $user->id,
        ]);

        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $processor = app(QuickSightseeingProcessorService::class);
        $seenPet = $processor->process($qs);

        $contact = $seenPet->contact;
        $this->assertInstanceOf(Contact::class, $contact);
        $this->assertSame('Test User', $contact->firstname);
        $this->assertSame('test@example.com', $contact->email);
    }

    public function test_processor_uses_the_name_and_phone_left_to_hold_the_animal(): void
    {
        $user = User::factory()->create(['name' => 'Cuenta', 'email' => 'cuenta@example.com']);
        $formSubmission = FormSubmission::factory()->create(['type' => 'QS', 'user_id' => $user->id]);
        $qs = QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'huellar_details' => $this->sampleHuellarData,
            'gps_latitude' => -34.6037,
            'gps_longitude' => -58.3816,
            'user_id' => $user->id,
            'can_hold_soon' => true,
            'holder_name' => 'Lucía',
            'holder_phone' => '11 5555 1234',
        ]);

        $this->actingAs($this->createAdmin());

        $contact = app(QuickSightseeingProcessorService::class)->process($qs)->contact;

        $this->assertSame('Lucía', $contact->firstname);
        $this->assertSame('11 5555 1234', $contact->mobile);
        $this->assertSame('cuenta@example.com', $contact->email);
    }

    public function test_processor_links_quick_sightseeing_to_seen_pet(): void
    {
        ['quickSightseeing' => $qs] = $this->createQsWithHuellarData();
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $processor = app(QuickSightseeingProcessorService::class);
        $seenPet = $processor->process($qs);

        $qs->refresh();
        $this->assertTrue($qs->isLinked());
        $this->assertSame($seenPet->id, $qs->linked_post_id);
        $this->assertSame(SeenPet::class, $qs->linked_post_type);
        $this->assertNotNull($qs->linked_at);
    }

    public function test_processor_uses_cached_huellar_details_without_refetching(): void
    {
        ['quickSightseeing' => $qs] = $this->createQsWithHuellarData();
        // huellar_details already set — HuellarService should not be called
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        // Bind a mock that would fail if called
        $this->mock(HuellarService::class, function ($mock) {
            $mock->shouldNotReceive('fetchDetailsForQuickSightseeing');
        });

        $processor = app(QuickSightseeingProcessorService::class);
        $seenPet = $processor->process($qs);

        $this->assertNotNull($seenPet->id);
    }

    public function test_processor_handles_flat_legacy_huellar_format(): void
    {
        // Old flat format (without 'data' wrapper)
        $flatData = [
            'species' => 'D',
            'gender' => 'F',
            'age_estimate' => 'P',
            'size' => 1,
            'coat_colors' => ['cream'],
            'coat_length' => 0,
            'eyes_color' => 'amber',
            'collar' => 'No',
            'collar_color' => null,
            'natural_description' => 'Cachorra pequeña color crema.',
        ];

        ['quickSightseeing' => $qs] = $this->createQsWithHuellarData($flatData);
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $processor = app(QuickSightseeingProcessorService::class);
        $seenPet = $processor->process($qs);

        $pet = $seenPet->petable;
        $this->assertSame('D', $pet->species);
        $this->assertSame('F', $pet->gender);
        $this->assertSame('#FFFDD0', $pet->coat_color_1); // cream
        $this->assertSame('N', $pet->collar);
    }

    public function test_processor_updates_existing_seen_pet_with_huellar_data(): void
    {
        ['quickSightseeing' => $qs] = $this->createQsWithHuellarData();
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $pet = Pet::factory()->create([
            'species' => Species::ANY->value,
            'gender' => Gender::UNDETERMINED->value,
            'size' => null,
            'coat_color_1' => null,
            'coat_color_2' => null,
            'eyes_color' => null,
            'description' => '',
            'collar' => Collar::UNDETERMINED->value,
            'huellar_details' => null,
        ]);

        $seenPet = SeenPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'species' => Species::ANY->value,
            'gender' => Gender::UNDETERMINED->value,
        ]);

        $qs->update([
            'linked_post_id' => $seenPet->id,
            'linked_post_type' => SeenPet::class,
        ]);

        $processor = app(QuickSightseeingProcessorService::class);
        $updatedSeenPet = $processor->process($qs);

        $this->assertSame($seenPet->id, $updatedSeenPet->id);

        $pet->refresh();
        $seenPet->refresh();

        $this->assertSame('D', $pet->species);
        $this->assertSame('M', $pet->gender);
        $this->assertSame(3, $pet->size);
        $this->assertSame('#000000', $pet->coat_color_1);
        $this->assertSame('#FFFFFF', $pet->coat_color_2);
        $this->assertSame('#5A3C28', $pet->eyes_color);
        $this->assertSame('Perro negro y blanco, pelaje liso.', $pet->description);
        $this->assertNotNull($pet->huellar_details);
        $this->assertSame('D', $seenPet->species);
        $this->assertSame('M', $seenPet->gender);
    }

    // -------------------------------------------------------------------------
    // Location: locality and province from the geocoder
    // -------------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function geocoderResult(string $locality, string $province): array
    {
        return [
            'lat' => -38.9516,
            'lng' => -68.0591,
            'accuracy' => 'ROOFTOP',
            'formatted_address' => "Catriel 100, {$locality}, {$province}, Argentina",
            'address_components' => [
                (object) ['long_name' => $locality, 'short_name' => $locality, 'types' => ['locality', 'political']],
                (object) ['long_name' => 'Confluencia', 'short_name' => 'Confluencia', 'types' => ['administrative_area_level_2', 'political']],
                (object) ['long_name' => $province, 'short_name' => 'Q', 'types' => ['administrative_area_level_1', 'political']],
            ],
        ];
    }

    public function test_gps_sighting_gets_locality_and_province_from_reverse_geocoding(): void
    {
        config(['geocoder.key' => 'test-key']);
        $this->mock(ReverseGeoCodeCoordinates::class, function ($mock) {
            $mock->shouldReceive('execute')->once()->with(-34.6037, -58.3816)
                ->andReturn($this->geocoderResult('Neuquén', 'Neuquén'));
        });
        $this->mock(GeoCodeAddressString::class)->shouldNotReceive('execute');
        ['quickSightseeing' => $qs] = $this->createQsWithHuellarData();

        $location = app(QuickSightseeingProcessorService::class)->createLocation($qs);

        $this->assertSame('Neuquén', $location->city);
        $this->assertSame('Neuquén', $location->state);
        $this->assertEqualsWithDelta(-34.6037, (float) $location->lat, 0.0001);
        $this->assertSame('Catriel 100, Neuquén, Neuquén, Argentina', $location->formatted_address);
    }

    public function test_manual_sighting_gets_coordinates_locality_and_province_from_geocoding(): void
    {
        config(['geocoder.key' => 'test-key']);
        $this->mock(GeoCodeAddressString::class, function ($mock) {
            $mock->shouldReceive('execute')->once()->with('Catriel y Elordi, Argentina')
                ->andReturn($this->geocoderResult('La Plata', 'Provincia de Buenos Aires'));
        });
        $qs = QuickSightseeing::factory()->create([
            'gps_latitude' => null,
            'gps_longitude' => null,
            'manual_location' => 'Catriel y Elordi',
        ]);

        $location = app(QuickSightseeingProcessorService::class)->createLocation($qs);

        $this->assertSame('La Plata', $location->city);
        $this->assertSame('Buenos Aires', $location->state);
        $this->assertSame('Catriel y Elordi', $location->zone);
        $this->assertEqualsWithDelta(-38.9516, (float) $location->lat, 0.0001);
    }

    public function test_manual_place_the_geocoder_cannot_find_keeps_no_coordinates(): void
    {
        config(['geocoder.key' => 'test-key']);
        $this->mock(GeoCodeAddressString::class, function ($mock) {
            $mock->shouldReceive('execute')->once()->andReturn([
                'lat' => 0,
                'lng' => 0,
                'accuracy' => 'result_not_found',
                'formatted_address' => 'result_not_found',
                'viewport' => 'result_not_found',
            ]);
        });
        $qs = QuickSightseeing::factory()->create([
            'gps_latitude' => null,
            'gps_longitude' => null,
            'manual_location' => 'ningún lugar',
        ]);

        $location = app(QuickSightseeingProcessorService::class)->createLocation($qs);

        $this->assertNull($location->lat);
        $this->assertNull($location->formatted_address);
        $this->assertSame('', $location->state);
    }

    public function test_geocoder_failure_still_keeps_the_sighting(): void
    {
        config(['geocoder.key' => 'test-key']);
        $this->mock(ReverseGeoCodeCoordinates::class, function ($mock) {
            $mock->shouldReceive('execute')->once()->andThrow(new \RuntimeException('REQUEST_DENIED'));
        });
        ['quickSightseeing' => $qs] = $this->createQsWithHuellarData();

        $location = app(QuickSightseeingProcessorService::class)->createLocation($qs);

        $this->assertTrue($location->exists);
        $this->assertSame('', $location->city);
        $this->assertEqualsWithDelta(-58.3816, (float) $location->lng, 0.0001);
    }

    public function test_no_geocoder_key_skips_geocoding(): void
    {
        config(['geocoder.key' => '']);
        $this->mock(ReverseGeoCodeCoordinates::class)->shouldNotReceive('execute');
        ['quickSightseeing' => $qs] = $this->createQsWithHuellarData();

        $location = app(QuickSightseeingProcessorService::class)->createLocation($qs);

        $this->assertSame('', $location->state);
        $this->assertEqualsWithDelta(-34.6037, (float) $location->lat, 0.0001);
    }
}
