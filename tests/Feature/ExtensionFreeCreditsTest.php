<?php

namespace Tests\Feature;

use App\Enums\PhotoLookupStatus;
use App\Jobs\RunPhotoLookupJob;
use App\Models\PhotoLookup;
use App\Models\User;
use App\Services\Extension\ExtensionAllowance;
use App\Services\PhotoLookup\ExtensionTokens;
use App\Services\PhotoLookup\PhotoLookupQuota;
use App\Services\PhotoLookup\PhotoLookupRefused;
use App\Services\PhotoLookup\StartPhotoLookup;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ExtensionAllowance::class)]
#[CoversClass(StartPhotoLookup::class)]
#[CoversClass(PhotoLookupQuota::class)]
class ExtensionFreeCreditsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'biz.photo_similarity.enabled' => true,
            'biz.photo_lookup.monthly_limit' => 2,
            'biz.extension.daily_free_credits' => 6,
        ]);

        Storage::fake(PhotoLookup::DISK);
        Permission::findOrCreate('system');
        Queue::fake();
    }

    public function test_a_search_from_the_extension_uses_a_free_credit_and_leaves_the_monthly_allowance_alone(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.photo-lookups.store'), $this->payload())
            ->assertStatus(202)
            ->assertJsonPath('free_credits', ['daily' => 6, 'remaining' => 5]);

        $lookup = PhotoLookup::query()->sole();
        $this->assertSame(ExtensionAllowance::KEY, $lookup->free_allowance);
        Queue::assertPushed(RunPhotoLookupJob::class, fn (RunPhotoLookupJob $job): bool => $job->lookup->is($lookup));

        $lookup->update(['status' => PhotoLookupStatus::Completed, 'completed_at' => now()]);
        $this->assertSame(2, app(PhotoLookupQuota::class)->remaining($user));
        $this->assertTrue(app(PhotoLookupQuota::class)->allows($user));
    }

    public function test_six_searches_a_day_are_free_then_the_monthly_allowance_then_a_refusal(): void
    {
        $user = User::factory()->create();
        PhotoLookup::factory()->for($user)->viaExtensionCredits()->completed()->count(5)->create();
        PhotoLookup::factory()->for($user)->viaExtensionCredits()->create();
        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.photo-lookups.store'), $this->payload())
            ->assertStatus(202)
            ->assertJsonPath('free_credits.remaining', 0);
        $this->assertNull(PhotoLookup::query()->latest('id')->first()->free_allowance);

        PhotoLookup::factory()->for($user)->completed()->count(2)->create();

        $this->postJson(route('api.extension.photo-lookups.store'), $this->payload())
            ->assertStatus(429)
            ->assertJsonPath('reason', PhotoLookupRefused::LIMIT_REACHED)
            ->assertJsonPath('message', 'Ya usaste los 6 créditos gratis de hoy de la extensión. Ya usaste las búsquedas por foto de este mes.');
    }

    public function test_searches_that_fail_or_see_no_pet_and_yesterdays_ones_give_the_credit_back(): void
    {
        $user = User::factory()->create();
        PhotoLookup::factory()->for($user)->viaExtensionCredits()->failed()->count(3)->create();
        PhotoLookup::factory()->for($user)->viaExtensionCredits()->count(2)->create(['status' => PhotoLookupStatus::NoPetVisible]);
        PhotoLookup::factory()->for($user)->viaExtensionCredits()->completed()->count(6)->create(['created_at' => now()->subDay()]);
        PhotoLookup::factory()->for($user)->completed()->create();

        $this->assertSame(6, app(ExtensionAllowance::class)->remaining($user));
    }

    public function test_the_web_form_never_spends_the_extension_credits(): void
    {
        $user = User::factory()->create();
        PhotoLookup::factory()->for($user)->completed()->count(2)->create();

        try {
            app(StartPhotoLookup::class)->start($user, $this->draft(), [UploadedFile::fake()->image('pet.jpg', 40, 40)]);
            $this->fail('The web form should have been refused.');
        } catch (PhotoLookupRefused $refused) {
            $this->assertSame('Ya usaste las búsquedas por foto de este mes.', $refused->getMessage());
        }

        $this->assertSame(6, app(ExtensionAllowance::class)->remaining($user));
    }

    public function test_the_account_reports_todays_free_credits(): void
    {
        $user = User::factory()->create();
        PhotoLookup::factory()->for($user)->viaExtensionCredits()->completed()->count(2)->create();
        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $this->getJson(route('api.extension.account'))
            ->assertOk()
            ->assertJsonPath('free_credits', ['daily' => 6, 'remaining' => 4]);
    }

    /**
     * @return array{species: string, gender: string, description: ?string}
     */
    private function draft(): array
    {
        return ['species' => 'D', 'gender' => 'U', 'description' => null];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return ['species' => 'D', 'images' => [UploadedFile::fake()->image('pet.jpg', 40, 40)]];
    }
}
