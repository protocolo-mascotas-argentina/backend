<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * The privacy policy states what the pages load. These keep the statement true.
 */
#[CoversNothing]
class ThirdPartyTrackersTest extends TestCase
{
    public function test_no_page_loads_the_facebook_sdk(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('connect.facebook.net', false)
            ->assertDontSee('fb-root', false);
    }

    public function test_the_privacy_policy_page_carries_no_facebook_sdk_either(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertDontSee('connect.facebook.net', false);
    }

    /**
     * Facebook login went after the SDK; Google login stays.
     */
    public function test_only_the_google_login_route_remains(): void
    {
        $this->assertFalse(app('router')->has('auth.facebook'));
        $this->assertTrue(app('router')->has('auth.google'));
    }

    public function test_the_paid_phone_lookup_is_gone(): void
    {
        $this->get('/consultar-telefono')->assertNotFound();
        $this->assertFalse(app('router')->has('phone-lookup.index'));
        $this->assertFalse(app('router')->has('phone-lookup.search'));
    }

    public function test_reporting_a_number_still_works(): void
    {
        $this->get(route('phone-reports.create'))->assertOk();
    }

    public function test_the_ai_poster_is_off_by_default(): void
    {
        $this->assertFalse((bool) config('biz.poster_studio.ai_image_enabled'));
    }
}
