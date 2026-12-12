<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CspViolationsController;
use App\Http\Controllers\API\CspReportController;
use App\Models\CspViolation;
use App\Models\User;
use App\Services\Csp\CspReportRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(CspReportController::class)]
#[CoversClass(CspReportRecorder::class)]
#[CoversClass(CspViolationsController::class)]
#[CoversClass(CspViolation::class)]
class CspReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<mixed>  $payload
     */
    private function report(array $payload, string $contentType = 'application/csp-report'): TestResponse
    {
        return $this->call('POST', route('api.csp-report'), [], [], [], ['CONTENT_TYPE' => $contentType], json_encode($payload));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function legacyReport(array $overrides = []): array
    {
        return ['csp-report' => $overrides + [
            'document-uri' => 'https://misionmascota.org/mascota/123/ver?token=secret#foto',
            'violated-directive' => 'script-src-attr',
            'effective-directive' => 'script-src-attr',
            'original-policy' => "script-src 'self'",
            'disposition' => 'report',
            'blocked-uri' => 'inline',
            'line-number' => 42,
            'source-file' => 'https://misionmascota.org/mascota/123/ver?token=secret',
            'script-sample' => 'this.form.submit()',
        ]];
    }

    public function test_a_legacy_report_is_stored_without_query_strings_or_ids(): void
    {
        $this->report($this->legacyReport())->assertNoContent();

        $violation = CspViolation::query()->sole();
        $this->assertSame('script-src-attr', $violation->directive);
        $this->assertSame('inline', $violation->blocked_uri);
        $this->assertSame('/mascota/{n}/ver', $violation->document_path);
        $this->assertSame('https://misionmascota.org/mascota/123/ver', $violation->source_file);
        $this->assertSame(42, $violation->line_number);
        $this->assertSame('this.form.submit()', $violation->sample);
        $this->assertSame('report', $violation->disposition);
        $this->assertSame(1, $violation->hits);
    }

    public function test_repeats_of_the_same_violation_only_count_up(): void
    {
        $this->report($this->legacyReport());
        $this->travel(2)->hours();
        $this->report($this->legacyReport(['document-uri' => 'https://misionmascota.org/mascota/456/ver']));

        $violation = CspViolation::query()->sole();
        $this->assertSame(2, $violation->hits);
        $this->assertTrue($violation->last_seen_at->gt($violation->first_seen_at));
    }

    public function test_a_different_line_is_a_different_violation(): void
    {
        $this->report($this->legacyReport());
        $this->report($this->legacyReport(['line-number' => 77]));

        $this->assertSame(2, CspViolation::query()->count());
    }

    public function test_a_reporting_api_batch_keeps_only_csp_violations(): void
    {
        $this->report([
            [
                'type' => 'csp-violation',
                'url' => 'https://misionmascota.org/perdidos',
                'body' => [
                    'documentURL' => 'https://misionmascota.org/perdidos?page=2',
                    'blockedURL' => 'https://evil.example/x.js?id=9',
                    'effectiveDirective' => 'script-src-elem',
                    'disposition' => 'enforce',
                    'lineNumber' => 3,
                ],
            ],
            ['type' => 'deprecation', 'body' => ['id' => 'foo']],
        ], 'application/reports+json')->assertNoContent();

        $violation = CspViolation::query()->sole();
        $this->assertSame('script-src-elem', $violation->directive);
        $this->assertSame('https://evil.example/x.js', $violation->blocked_uri);
        $this->assertSame('/perdidos', $violation->document_path);
        $this->assertSame('enforce', $violation->disposition);
    }

    public function test_a_batch_is_capped(): void
    {
        $reports = collect(range(1, CspReportRecorder::MAX_REPORTS_PER_REQUEST + 5))
            ->map(fn (int $line): array => ['type' => 'csp-violation', 'body' => [
                'documentURL' => 'https://misionmascota.org/',
                'effectiveDirective' => 'style-src-elem',
                'blockedURL' => 'inline',
                'lineNumber' => $line,
            ]])->all();

        $this->report($reports, 'application/reports+json');

        $this->assertSame(CspReportRecorder::MAX_REPORTS_PER_REQUEST, CspViolation::query()->count());
    }

    public function test_extension_noise_and_garbage_are_ignored(): void
    {
        $this->report($this->legacyReport(['source-file' => 'chrome-extension://abc/content.js']))->assertNoContent();
        $this->report($this->legacyReport(['blocked-uri' => 'moz-extension://abc/inject.js']))->assertNoContent();
        $this->report($this->legacyReport(['effective-directive' => 'script-src<script>', 'violated-directive' => null]))->assertNoContent();
        $this->report(['hello' => 'world'])->assertNoContent();
        $this->call('POST', route('api.csp-report'), [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], 'not json')->assertNoContent();

        $this->assertSame(0, CspViolation::query()->count());
    }

    public function test_an_oversized_body_is_dropped(): void
    {
        $this->report($this->legacyReport(['script-sample' => str_repeat('a', CspReportController::MAX_BODY_BYTES)]))->assertNoContent();

        $this->assertSame(0, CspViolation::query()->count());
    }

    public function test_long_values_are_truncated(): void
    {
        $this->report($this->legacyReport([
            'blocked-uri' => 'https://cdn.example/'.str_repeat('a', 400),
            'script-sample' => str_repeat('b', 400),
        ]));

        $violation = CspViolation::query()->sole();
        $this->assertSame(255, strlen($violation->blocked_uri));
        $this->assertSame(255, strlen((string) $violation->sample));
    }

    public function test_old_violations_are_pruned(): void
    {
        $stale = CspViolation::factory()->create(['last_seen_at' => now()->subDays(CspViolation::RETENTION_DAYS + 1)]);
        $fresh = CspViolation::factory()->create();

        $this->artisan('model:prune', ['--model' => [CspViolation::class]])->assertSuccessful();

        $this->assertModelMissing($stale);
        $this->assertModelExists($fresh);
    }

    public function test_the_policy_points_browsers_at_the_endpoint(): void
    {
        config(['csp.enabled' => true, 'csp.enabled_while_hot_reloading' => true]);

        $response = $this->get('/login');

        $this->assertStringContainsString('report-uri /api/csp-report', (string) $response->headers->get('Content-Security-Policy-Report-Only'));
        $this->assertStringContainsString('report-to csp', (string) $response->headers->get('Content-Security-Policy-Report-Only'));
        $this->assertStringContainsString('csp="'.rtrim((string) config('app.url'), '/').'/api/csp-report"', (string) $response->headers->get('Reporting-Endpoints'));
    }

    public function test_admin_page_needs_the_system_permission(): void
    {
        Permission::findOrCreate('system');

        $this->get(route('admin.system.csp-violations.index'))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('admin.system.csp-violations.index'))->assertForbidden();
    }

    public function test_admin_page_lists_the_most_frequent_first_and_filters_by_directive(): void
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        CspViolation::factory()->create(['sample' => 'rare-handler()', 'hits' => 2]);
        CspViolation::factory()->create(['sample' => 'common-handler()', 'hits' => 90]);
        CspViolation::factory()->directive('style-src-elem')->create(['sample' => 'inline-style-block', 'hits' => 5]);

        $this->actingAs($admin)
            ->get(route('admin.system.csp-violations.index'))
            ->assertOk()
            ->assertSeeInOrder(['common-handler()', 'inline-style-block', 'rare-handler()']);

        $this->actingAs($admin)
            ->get(route('admin.system.csp-violations.index', ['directive' => 'style-src-elem']))
            ->assertOk()
            ->assertSee('inline-style-block')
            ->assertDontSee('common-handler()');
    }
}
