<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminPhoneReportsController;
use App\Models\PhoneReport;
use App\Models\User;
use App\Utils\Enums\PhoneReportReason;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminPhoneReportsController::class)]
class AdminPhoneReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::create(['name' => 'view dashboard']);
    }

    public function test_guest_cannot_access_admin_phone_reports(): void
    {
        $this->get(route('admin.phone-reports.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_access_admin_phone_reports(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.phone-reports.index'))
            ->assertForbidden();
    }

    public function test_admin_can_access_phone_reports_index(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('view dashboard');

        PhoneReport::factory()->count(3)->create();

        $this->actingAs($admin)
            ->get(route('admin.phone-reports.index'))
            ->assertOk()
            ->assertViewIs('admin.phone-reports.index')
            ->assertViewHas('phoneReports');
    }

    public function test_admin_can_filter_phone_reports_by_reason(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('view dashboard');

        PhoneReport::factory()->create(['reason' => PhoneReportReason::Phishing]);
        PhoneReport::factory()->create(['reason' => PhoneReportReason::Spam]);
        PhoneReport::factory()->create(['reason' => PhoneReportReason::Scam]);

        $this->actingAs($admin)
            ->get(route('admin.phone-reports.index', ['reason' => PhoneReportReason::Phishing->value]))
            ->assertOk()
            ->assertViewHas('phoneReports', function ($reports) {
                return $reports->count() === 1 &&
                    $reports->first()->reason === PhoneReportReason::Phishing;
            });
    }

    public function test_admin_can_search_phone_reports(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('view dashboard');

        PhoneReport::factory()->withPhone('11 1234-5678')->create();
        PhoneReport::factory()->withPhone('11 9999-8888')->create();

        $this->actingAs($admin)
            ->get(route('admin.phone-reports.index', ['search' => '1234']))
            ->assertOk()
            ->assertViewHas('phoneReports', function ($reports) {
                return $reports->count() === 1;
            });
    }

    public function test_admin_can_view_single_phone_report(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('view dashboard');

        $report = PhoneReport::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.phone-reports.show', $report))
            ->assertOk()
            ->assertViewIs('admin.phone-reports.show')
            ->assertViewHas('phoneReport')
            ->assertViewHas('relatedReports');
    }

    public function test_admin_can_see_related_reports_for_same_phone(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('view dashboard');

        // Create multiple reports for the same phone number
        $report1 = PhoneReport::factory()->withPhone('11 1234-5678')->create();
        $report2 = PhoneReport::factory()->withPhone('11 1234-5678')->create();
        $report3 = PhoneReport::factory()->withPhone('11 9999-9999')->create();

        $this->actingAs($admin)
            ->get(route('admin.phone-reports.show', $report1))
            ->assertOk()
            ->assertViewHas('relatedReports', function ($related) use ($report2) {
                // Should only include report2, not report1 itself or report3
                return $related->count() === 1 &&
                    $related->first()->id === $report2->id;
            });
    }

    public function test_admin_can_delete_phone_report(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('view dashboard');

        $report = PhoneReport::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.phone-reports.destroy', $report))
            ->assertRedirect(route('admin.phone-reports.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('phone_reports', ['id' => $report->id]);
    }

    public function test_user_without_permission_cannot_delete_phone_report(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $report = PhoneReport::factory()->create();

        $this->actingAs($user)
            ->delete(route('admin.phone-reports.destroy', $report))
            ->assertForbidden();

        $this->assertDatabaseHas('phone_reports', ['id' => $report->id]);
    }

    public function test_the_index_sorts_by_a_whitelisted_column_only(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.phone-reports.index', [
            'sort' => 'description',
            'dir' => 'sideways',
            'per_page' => 7,
        ]));

        $response->assertOk();
        $this->assertSame('fecha', $response->viewData('sort'));
        $this->assertSame('desc', $response->viewData('direction'));
        $this->assertSame(50, $response->viewData('perPage'));
    }

    public function test_the_index_counts_distinct_and_repeated_numbers(): void
    {
        PhoneReport::factory()->count(2)->create(['phone_normalized' => '5491111111111']);
        PhoneReport::factory()->create(['phone_normalized' => '5492222222222']);

        $stats = $this->actingAs($this->admin())
            ->get(route('admin.phone-reports.index'))
            ->assertOk()
            ->viewData('stats');

        $this->assertSame(3, $stats['total']);
        $this->assertSame(2, $stats['numbers']);
        $this->assertSame(1, $stats['repeated']);
    }

    public function test_an_unknown_reason_filter_is_ignored(): void
    {
        PhoneReport::factory()->create();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.phone-reports.index', ['reason' => 'inexistente']));

        $response->assertOk();
        $this->assertNull($response->viewData('currentReason'));
        $this->assertSame(1, $response->viewData('phoneReports')->total());
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('view dashboard');

        return $admin;
    }
}
