<?php

namespace Tests\Feature;

use App\Http\Controllers\PhoneReportController;
use App\Models\PhoneReport;
use App\Models\User;
use App\Utils\Enums\PhoneReportChannel;
use App\Utils\Enums\PhoneReportReason;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(PhoneReportController::class)]
class PhoneReportTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeRecaptcha();
    }

    public function test_guest_can_access_report_form(): void
    {
        $this->get(route('phone-reports.create'))
            ->assertOk()
            ->assertViewIs('phone-reports.create');
    }

    public function test_authenticated_user_can_access_report_form(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('phone-reports.create'))
            ->assertOk()
            ->assertViewIs('phone-reports.create');
    }

    public function test_authenticated_user_can_submit_phone_report(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->post(route('phone-reports.store'), [
                'phone' => '11 1234-5678',
                'reason' => PhoneReportReason::Phishing->value,
                'channel' => PhoneReportChannel::WhatsApp->value,
                'call_date' => '2024-01-15',
                'call_time' => '14:30',
                'description' => 'Me llamaron diciendo que tenían a mi mascota y pedían dinero para devolverla.',
                'g-recaptcha-response' => 'test-token',
            ])
            ->assertRedirect(route('phone-reports.success'));

        $this->assertDatabaseHas('phone_reports', [
            'user_id' => $user->id,
            'phone_raw' => '11 1234-5678',
            'phone_normalized' => '5491112345678',
            'reason' => PhoneReportReason::Phishing->value,
            'channel' => PhoneReportChannel::WhatsApp->value,
        ]);
    }

    public function test_phone_report_requires_phone_number(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->post(route('phone-reports.store'), [
                'reason' => PhoneReportReason::Scam->value,
                'description' => 'Esta es una descripción suficientemente larga para el reporte.',
                'g-recaptcha-response' => 'test-token',
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_phone_report_requires_reason(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->post(route('phone-reports.store'), [
                'phone' => '11 1234-5678',
                'description' => 'Esta es una descripción suficientemente larga para el reporte.',
                'g-recaptcha-response' => 'test-token',
            ])
            ->assertSessionHasErrors('reason');
    }

    public function test_phone_report_requires_description_min_length(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->post(route('phone-reports.store'), [
                'phone' => '11 1234-5678',
                'reason' => PhoneReportReason::Spam->value,
                'description' => 'Muy corto',
                'g-recaptcha-response' => 'test-token',
            ])
            ->assertSessionHasErrors('description');
    }

    public function test_phone_normalization_works_correctly(): void
    {
        // Test various Argentine phone formats
        $testCases = [
            '11 1234-5678' => '5491112345678',
            '+54 9 11 1234 5678' => '5491112345678',
            '011 1234-5678' => '5491112345678',
            '1112345678' => '5491112345678',
            '15 1234-5678' => '54912345678',
        ];

        foreach ($testCases as $input => $expected) {
            $normalized = PhoneReport::normalizePhone($input);
            $this->assertEquals($expected, $normalized, "Failed for input: {$input}");
        }
    }

    public function test_success_page_is_accessible_after_report(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('phone-reports.success'))
            ->assertOk()
            ->assertViewIs('phone-reports.success');
    }

    public function test_phone_report_without_optional_fields(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->post(route('phone-reports.store'), [
                'phone' => '11 9876-5432',
                'reason' => PhoneReportReason::Extortion->value,
                'description' => 'Me pidieron plata amenazando con hacerle daño a mi mascota.',
                'g-recaptcha-response' => 'test-token',
            ])
            ->assertRedirect(route('phone-reports.success'));

        $this->assertDatabaseHas('phone_reports', [
            'user_id' => $user->id,
            'phone_raw' => '11 9876-5432',
            'reason' => PhoneReportReason::Extortion->value,
            'channel' => null,
            'call_datetime' => null,
        ]);
    }

    public function test_scope_by_normalized_phone_works(): void
    {
        $user = User::factory()->create();

        PhoneReport::factory()->withPhone('11 1234-5678')->create(['user_id' => $user->id]);
        PhoneReport::factory()->withPhone('11 1234-5678')->create(['user_id' => $user->id]);
        PhoneReport::factory()->withPhone('11 9999-9999')->create(['user_id' => $user->id]);

        $reports = PhoneReport::byNormalizedPhone('11 1234-5678')->get();

        $this->assertCount(2, $reports);
    }
}
