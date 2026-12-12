<?php

namespace Tests\Feature;

use App\Http\Middleware\ThrottleRequestsPerRoute;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ThrottleRequestsPerRoute::class)]
class ThrottleRequestsPerRouteTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'throttle:2,1'])->group(function () {
            Route::get('/_throttle/a', fn () => 'a');
            Route::get('/_throttle/b', fn () => 'b');
            Route::get('/_throttle/item/{id}', fn () => 'item');
        });

        RateLimiter::for('_throttle-named', fn () => Limit::perMinute(1)->by('shared'));
        Route::middleware(['web', 'throttle:_throttle-named'])->group(function () {
            Route::get('/_throttle/named-a', fn () => 'named-a');
            Route::get('/_throttle/named-b', fn () => 'named-b');
        });
    }

    public function test_each_route_counts_on_its_own(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/_throttle/a')->assertOk();
        $this->actingAs($user)->get('/_throttle/a')->assertOk();

        $this->actingAs($user)->get('/_throttle/b')->assertOk();
    }

    public function test_a_route_is_still_limited(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/_throttle/a')->assertOk();
        $this->actingAs($user)->get('/_throttle/a')->assertOk();

        $this->actingAs($user)->get('/_throttle/a')->assertTooManyRequests();
    }

    public function test_route_parameters_share_the_route_counter(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/_throttle/item/1')->assertOk();
        $this->actingAs($user)->get('/_throttle/item/2')->assertOk();

        $this->actingAs($user)->get('/_throttle/item/3')->assertTooManyRequests();
    }

    public function test_users_do_not_share_a_counter(): void
    {
        [$first, $second] = User::factory()->count(2)->create();

        $this->actingAs($first)->get('/_throttle/a')->assertOk();
        $this->actingAs($first)->get('/_throttle/a')->assertOk();

        $this->actingAs($second)->get('/_throttle/a')->assertOk();
    }

    public function test_guests_are_limited_per_route(): void
    {
        $this->get('/_throttle/a')->assertOk();
        $this->get('/_throttle/a')->assertOk();
        $this->get('/_throttle/a')->assertTooManyRequests();

        $this->get('/_throttle/b')->assertOk();
    }

    public function test_named_limiters_keep_their_own_keys(): void
    {
        $this->get('/_throttle/named-a')->assertOk();

        $this->get('/_throttle/named-b')->assertTooManyRequests();
    }
}
