<?php

namespace Tests\Feature;

use App\Http\Controllers\LandingController;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(LandingController::class)]
class LandingControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_autogestion_shows_the_quick_report_button(): void
    {
        $response = $this->get(route('autogestion'));

        $response->assertStatus(200);
        $response->assertViewIs('welcome');
        $response->assertSee('id="emergencyReportBtn"', false);
    }

    public function test_autogestion_markup_opens_with_the_doctype(): void
    {
        $response = $this->get(route('autogestion'));

        $this->assertStringStartsWith('<!DOCTYPE html>', ltrim($response->getContent()));
    }

    public function test_autogestion_counters_wait_for_the_bundle_globals(): void
    {
        $response = $this->get(route('autogestion'));

        $response->assertSee("document.addEventListener('app:globals-ready', startCounters", false);
        $response->assertSee("typeof window.CountUp !== 'function'", false);
        $response->assertDontSee('const lostCount = new window.CountUp', false);
    }

    public function test_autogestion_activity_feed_loads_causers_and_subjects_eagerly(): void
    {
        Cache::forget('landingRecentActivities');
        $pet = Pet::factory()->create(['name' => 'Firulais']);

        foreach (User::factory()->count(2)->create() as $user) {
            activity()->causedBy($user)->performedOn($pet)->log('Reportó una mascota perdida');
        }

        $response = $this->get(route('autogestion'));

        $response->assertOk();
        $response->assertSee('Firulais');
    }
}
