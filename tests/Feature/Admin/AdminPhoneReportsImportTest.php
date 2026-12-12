<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AdminPhoneReportsController;
use App\Models\PhoneReport;
use App\Models\User;
use App\Utils\Enums\PhoneReportReason;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(AdminPhoneReportsController::class)]
class AdminPhoneReportsImportTest extends TestCase
{
    use DatabaseTransactions;

    private function createAdminUser(): User
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'view dashboard']);

        $user = User::factory()->create();
        $user->givePermissionTo('view dashboard');

        return $user;
    }

    public function test_admin_can_view_import_form(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->get(route('admin.phone-reports.import.form'));

        $response->assertOk();
        $response->assertViewIs('admin.phone-reports.import');
    }

    public function test_guest_cannot_view_import_form(): void
    {
        $response = $this->get(route('admin.phone-reports.import.form'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_import_form(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.phone-reports.import.form'));

        $response->assertForbidden();
    }

    public function test_admin_can_import_csv_file(): void
    {
        $user = $this->createAdminUser();

        $csvContent = "phone_raw,reason,channel,description\n";
        $csvContent .= "+54 9 11 1234-5678,scam,whatsapp,\"Test description for scam\"\n";
        $csvContent .= '2996123456,phishing,voice_call,"Test phishing report"';

        $file = UploadedFile::fake()->createWithContent('phones.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('admin.phone-reports.import'), [
            'csv_file' => $file,
            'skip_duplicates' => true,
        ]);

        $response->assertRedirect(route('admin.phone-reports.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('phone_reports', [
            'phone_raw' => '+54 9 11 1234-5678',
            'reason' => PhoneReportReason::Scam->value,
            'description' => 'Test description for scam',
        ]);

        $this->assertDatabaseHas('phone_reports', [
            'phone_raw' => '2996123456',
            'reason' => PhoneReportReason::Phishing->value,
            'description' => 'Test phishing report',
        ]);
    }

    public function test_import_skips_duplicates_when_option_enabled(): void
    {
        $user = $this->createAdminUser();

        // Create an existing report
        PhoneReport::create([
            'user_id' => $user->id,
            'phone_raw' => '+54 9 11 1234-5678',
            'phone_normalized' => PhoneReport::normalizePhone('+54 9 11 1234-5678'),
            'reason' => PhoneReportReason::Scam,
            'description' => 'Existing report',
        ]);

        $csvContent = "phone_raw,reason,channel,description\n";
        $csvContent .= "+54 9 11 1234-5678,scam,whatsapp,\"Duplicate report\"\n";
        $csvContent .= '2996999999,spam,sms,"New report"';

        $file = UploadedFile::fake()->createWithContent('phones.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('admin.phone-reports.import'), [
            'csv_file' => $file,
            'skip_duplicates' => true,
        ]);

        $response->assertRedirect(route('admin.phone-reports.index'));

        // Should not create duplicate
        $this->assertEquals(1, PhoneReport::where('phone_raw', '+54 9 11 1234-5678')->count());

        // Should create new one
        $this->assertDatabaseHas('phone_reports', [
            'phone_raw' => '2996999999',
        ]);
    }

    public function test_import_fails_with_missing_required_columns(): void
    {
        $user = $this->createAdminUser();

        $csvContent = "phone,motivo,desc\n";
        $csvContent .= '+54 9 11 1234-5678,scam,Test';

        $file = UploadedFile::fake()->createWithContent('phones.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('admin.phone-reports.import'), [
            'csv_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_import_handles_invalid_reason_values(): void
    {
        $user = $this->createAdminUser();

        $csvContent = "phone_raw,reason,channel,description\n";
        $csvContent .= "+54 9 11 1234-5678,invalid_reason,whatsapp,\"Test\"\n";
        $csvContent .= '2996123456,scam,whatsapp,"Valid row"';

        $file = UploadedFile::fake()->createWithContent('phones.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('admin.phone-reports.import'), [
            'csv_file' => $file,
        ]);

        $response->assertRedirect(route('admin.phone-reports.index'));

        // Invalid row should be skipped
        $this->assertDatabaseMissing('phone_reports', [
            'phone_raw' => '+54 9 11 1234-5678',
        ]);

        // Valid row should be imported
        $this->assertDatabaseHas('phone_reports', [
            'phone_raw' => '2996123456',
        ]);
    }

    public function test_import_requires_csv_file(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->post(route('admin.phone-reports.import'), []);

        $response->assertRedirect();
        $response->assertSessionHasErrors('csv_file');
    }

    public function test_import_normalizes_phone_numbers(): void
    {
        $user = $this->createAdminUser();

        $csvContent = "phone_raw,reason,channel,description\n";
        $csvContent .= '+54 9 11 1234-5678,scam,whatsapp,"Test"';

        $file = UploadedFile::fake()->createWithContent('phones.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('admin.phone-reports.import'), [
            'csv_file' => $file,
        ]);

        $response->assertRedirect(route('admin.phone-reports.index'));

        $report = PhoneReport::where('phone_raw', '+54 9 11 1234-5678')->first();
        $this->assertNotNull($report);
        $this->assertEquals('5491112345678', $report->phone_normalized);
    }

    public function test_import_assigns_current_user_as_reporter(): void
    {
        $user = $this->createAdminUser();

        $csvContent = "phone_raw,reason,channel,description\n";
        $csvContent .= '2996111222,scam,whatsapp,"Test"';

        $file = UploadedFile::fake()->createWithContent('phones.csv', $csvContent);

        $this->actingAs($user)->post(route('admin.phone-reports.import'), [
            'csv_file' => $file,
        ]);

        $this->assertDatabaseHas('phone_reports', [
            'phone_raw' => '2996111222',
            'user_id' => $user->id,
        ]);
    }

    public function test_index_shows_import_button(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->get(route('admin.phone-reports.index'));

        $response->assertOk();
        $response->assertSee('Importar CSV');
        $response->assertSee(route('admin.phone-reports.import.form'));
    }
}
