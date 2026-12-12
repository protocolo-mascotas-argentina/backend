<?php

namespace Tests\Feature;

use App\Models\InstagramAccount;
use Database\Seeders\InstagramAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(InstagramAccountsSeeder::class)]
class InstagramAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_only_demo_accounts(): void
    {
        $this->seed(InstagramAccountsSeeder::class);

        $handles = InstagramAccount::query()->pluck('handle');

        $this->assertNotEmpty($handles);
        $handles->each(fn (string $handle) => $this->assertStringStartsWith('demo.', $handle));
    }

    public function test_is_idempotent(): void
    {
        $this->seed(InstagramAccountsSeeder::class);
        $count = InstagramAccount::query()->count();

        $this->seed(InstagramAccountsSeeder::class);

        $this->assertSame($count, InstagramAccount::query()->count());
    }

    public function test_never_seeds_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->app->make(InstagramAccountsSeeder::class)->run();

        $this->assertSame(0, InstagramAccount::query()->count());
    }
}
