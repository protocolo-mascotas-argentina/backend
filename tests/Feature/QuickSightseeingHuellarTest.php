<?php

namespace Tests\Feature;

use App\Ai\Agents\HuellarAgent;
use App\Http\Controllers\Admin\QuickSightseeingHuellarController;
use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(QuickSightseeingHuellarController::class)]
class QuickSightseeingHuellarTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['media-library.disk_name' => 'public']);
    }

    private function createQuickSightseeingSetup(): array
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
        ]);

        $quickSightseeing = QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
        ]);

        return compact('formSubmission', 'quickSightseeing');
    }

    private function createAdminWithSystemPermission(): User
    {
        Permission::findOrCreate('system');

        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        return $admin;
    }

    /**
     * @return array<string, mixed>
     */
    private function agentAnswer(array $overrides = []): array
    {
        return array_merge([
            'species' => 'D',
            'gender' => 'M',
            'age_estimate' => 'A',
            'size' => 3,
            'coat_colors' => ['black', 'white'],
            'coat_length' => 1,
            'coat_type' => 'Smooth',
            'tail_length' => 'unknown',
            'eyes_color' => 'deep_brown',
            'distinctive_characteristics' => ['Orejas caídas'],
            'natural_description' => 'Perro mediano negro y blanco.',
            'collar' => 'No',
            'collar_color' => 'none',
            'collar_description' => '',
        ], $overrides);
    }

    private function createTempImage(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'huellar_qs_test_').'.jpg';
        $image = imagecreatetruecolor(100, 100);
        imagejpeg($image, $path);
        imagedestroy($image);

        return $path;
    }

    public function test_admin_can_fetch_huellar_details_for_quick_sightseeing(): void
    {
        HuellarAgent::fake([$this->agentAnswer()]);

        ['formSubmission' => $formSubmission, 'quickSightseeing' => $quickSightseeing] = $this->createQuickSightseeingSetup();
        $quickSightseeing->addMedia($this->createTempImage())->toMediaCollection('photos');

        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('admin.quick-sightings.huellar.fetch', $formSubmission));

        $response->assertOk();
        $response->assertJson(['status' => 'success']);
    }

    public function test_huellar_data_persists_in_database(): void
    {
        HuellarAgent::fake([$this->agentAnswer(['size' => 4, 'tail_length' => '0', 'collar_color' => 'none'])]);

        ['formSubmission' => $formSubmission, 'quickSightseeing' => $quickSightseeing] = $this->createQuickSightseeingSetup();
        $quickSightseeing->addMedia($this->createTempImage())->toMediaCollection('photos');

        $admin = $this->createAdminWithSystemPermission();

        $this->actingAs($admin)->postJson(route('admin.quick-sightings.huellar.fetch', $formSubmission));

        $quickSightseeing->refresh();
        $this->assertSame(4, data_get($quickSightseeing->huellar_details, 'data.size'));
        $this->assertSame(0, data_get($quickSightseeing->huellar_details, 'data.tail_length'));
        $this->assertNull(data_get($quickSightseeing->huellar_details, 'data.collar_color'));
        $this->assertNull(data_get($quickSightseeing->huellar_details, 'data.collar_description'));
        $this->assertSame(['black', 'white'], data_get($quickSightseeing->huellar_details, 'data.coat_colors'));
    }

    public function test_fetch_activity_log_is_recorded(): void
    {
        HuellarAgent::fake([$this->agentAnswer()]);

        ['formSubmission' => $formSubmission, 'quickSightseeing' => $quickSightseeing] = $this->createQuickSightseeingSetup();
        $quickSightseeing->addMedia($this->createTempImage())->toMediaCollection('photos');

        $admin = $this->createAdminWithSystemPermission();

        $this->actingAs($admin)->postJson(route('admin.quick-sightings.huellar.fetch', $formSubmission));

        $activity = Activity::where('subject_type', QuickSightseeing::class)
            ->where('subject_id', $quickSightseeing->id)
            ->where('causer_id', $admin->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('Consultó detalles en Huellar para avistamiento rápido', $activity->description);
    }

    public function test_fetch_regular_user_gets_403(): void
    {
        ['formSubmission' => $formSubmission] = $this->createQuickSightseeingSetup();
        $regularUser = User::factory()->create();

        $response = $this->actingAs($regularUser)->postJson(route('admin.quick-sightings.huellar.fetch', $formSubmission));

        $response->assertForbidden();
    }

    public function test_admin_can_update_huellar_details_with_valid_json(): void
    {
        ['formSubmission' => $formSubmission, 'quickSightseeing' => $quickSightseeing] = $this->createQuickSightseeingSetup();
        $quickSightseeing->update(['huellar_details' => ['breed' => 'Old']]);

        $admin = $this->createAdminWithSystemPermission();

        $newData = ['breed' => 'Beagle', 'confidence' => 0.99];

        $response = $this->actingAs($admin)->putJson(route('admin.quick-sightings.huellar.update', $formSubmission), [
            'huellar_details' => json_encode($newData),
        ]);

        $response->assertOk();
        $response->assertJson(['status' => 'success']);

        $quickSightseeing->refresh();
        $this->assertEquals($newData, $quickSightseeing->huellar_details);
    }

    public function test_update_invalid_json_returns_422(): void
    {
        ['formSubmission' => $formSubmission, 'quickSightseeing' => $quickSightseeing] = $this->createQuickSightseeingSetup();
        $quickSightseeing->update(['huellar_details' => ['breed' => 'Old']]);

        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->putJson(route('admin.quick-sightings.huellar.update', $formSubmission), [
            'huellar_details' => '{invalid json}',
        ]);

        $response->assertStatus(422);
        $response->assertJson(['status' => 'error']);
    }

    public function test_update_regular_user_gets_403(): void
    {
        ['formSubmission' => $formSubmission] = $this->createQuickSightseeingSetup();
        $regularUser = User::factory()->create();

        $response = $this->actingAs($regularUser)->putJson(route('admin.quick-sightings.huellar.update', $formSubmission), [
            'huellar_details' => json_encode(['breed' => 'Poodle']),
        ]);

        $response->assertForbidden();
    }

    public function test_update_activity_log_is_recorded(): void
    {
        ['formSubmission' => $formSubmission, 'quickSightseeing' => $quickSightseeing] = $this->createQuickSightseeingSetup();
        $quickSightseeing->update(['huellar_details' => ['breed' => 'Old']]);

        $admin = $this->createAdminWithSystemPermission();

        $this->actingAs($admin)->putJson(route('admin.quick-sightings.huellar.update', $formSubmission), [
            'huellar_details' => json_encode(['breed' => 'Beagle']),
        ]);

        $activity = Activity::where('subject_type', QuickSightseeing::class)
            ->where('subject_id', $quickSightseeing->id)
            ->where('causer_id', $admin->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('Editó detalles de Huellar manualmente para avistamiento rápido', $activity->description);
    }

    public function test_quick_sightseeing_without_photos_returns_error(): void
    {
        ['formSubmission' => $formSubmission] = $this->createQuickSightseeingSetup();

        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('admin.quick-sightings.huellar.fetch', $formSubmission));

        $response->assertStatus(400);
        $response->assertJson(['status' => 'error', 'msg' => 'El avistamiento no tiene fotos disponibles']);
    }
}
