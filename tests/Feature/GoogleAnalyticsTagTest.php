<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

#[CoversNothing]
class GoogleAnalyticsTagTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_tag_is_left_out_without_a_measurement_id(): void
    {
        config(['services.google.analytics_id' => null]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('googletagmanager.com/gtag/js', false);
    }

    public function test_the_tag_uses_the_configured_measurement_id(): void
    {
        config(['services.google.analytics_id' => 'G-TEST12345']);

        $this->get('/')
            ->assertOk()
            ->assertSee('googletagmanager.com/gtag/js?id=G-TEST12345', false)
            ->assertSee("gtag('config', 'G-TEST12345')", false);
    }
}
