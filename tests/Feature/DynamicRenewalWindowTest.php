<?php

namespace Tests\Feature;

use App\Events\PostRenewed;
use App\Listeners\RenewPost;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\PostRenewedNotification;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(RenewPost::class)]
class DynamicRenewalWindowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-07-08 12:00:00');
        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createLostPet(User $user, int $ageInDays): LostPet
    {
        $pet = Pet::factory()->create(['name' => 'TestPet']);

        $lostPet = LostPet::factory()->create([
            'user_id' => $user->id,
            'contact_id' => Contact::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Firulais',
            'expires_at' => now()->copy()->subDay(),
        ]);

        $lostPet->forceFill(['created_at' => now()->copy()->subDays($ageInDays)])->saveQuietly();

        return $lostPet->fresh();
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function lostPetAgeBands(): array
    {
        return [
            'under 30 days old renews for 15 days' => [10, 15],
            '30 to 180 days old renews for 30 days' => [90, 30],
            '180 to 365 days old renews for 60 days' => [200, 60],
            'over a year old renews for 90 days' => [400, 90],
        ];
    }

    #[DataProvider('lostPetAgeBands')]
    public function test_lost_pet_renewal_window_depends_on_post_age(int $ageInDays, int $expectedDays): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPet($user, $ageInDays);

        event(new PostRenewed($user, $lostPet->petable, $lostPet));

        $lostPet->refresh();

        $this->assertSame(
            now()->copy()->addDays($expectedDays)->toDateString(),
            $lostPet->expires_at->toDateString()
        );
        $this->assertSame(PostStatus::ACTIVE->value, $lostPet->status);
    }

    public function test_found_pet_always_renews_for_fifteen_days(): void
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create(['name' => 'TestPet']);

        $foundPet = FoundPet::factory()->create([
            'user_id' => $user->id,
            'contact_id' => Contact::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Manchas',
            'expires_at' => now()->copy()->subDay(),
        ]);

        $foundPet->forceFill(['created_at' => now()->copy()->subDays(400)])->saveQuietly();
        $foundPet = $foundPet->fresh();

        event(new PostRenewed($user, $foundPet->petable, $foundPet));

        $foundPet->refresh();

        $this->assertSame(
            now()->copy()->addDays(15)->toDateString(),
            $foundPet->expires_at->toDateString()
        );
    }

    public function test_renewal_activity_records_the_granted_window(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPet($user, 200);

        event(new PostRenewed($user, $lostPet->petable, $lostPet));

        $activity = Activity::query()
            ->where('subject_type', LostPet::class)
            ->where('subject_id', $lostPet->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame(60, $activity->properties['days_renewed']);
        $this->assertSame(
            now()->copy()->addDays(60)->format('Y-m-d'),
            $activity->properties['new_expiry_date']
        );

        Notification::assertSentOnDemand(PostRenewedNotification::class);
    }

    public function test_pet_exposes_renewal_preview_for_the_owner_ui(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPet($user, 400);

        $pet = $lostPet->petable->fresh();

        $this->assertSame('90 días', $pet->renewalWindowLabel());
        $this->assertSame(
            now()->copy()->addDays(90)->toDateString(),
            $pet->renewalExpiresAt()->toDateString()
        );
    }
}
