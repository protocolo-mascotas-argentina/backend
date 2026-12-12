<?php

namespace Tests\Feature;

use App\Events\PostRenewed;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Traits\HasHeartbeat;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(HasHeartbeat::class)]
class PostHeartbeatTest extends TestCase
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

    public function test_register_heartbeat_stamps_the_timestamp_without_touching_the_counter(): void
    {
        $lostPet = LostPet::factory()->create(['heartbeats' => 3, 'last_heartbeat_at' => null]);

        $lostPet->registerHeartbeat();

        $this->assertSame(3, $lostPet->heartbeats);
        $this->assertTrue(now()->equalTo($lostPet->last_heartbeat_at));
        $this->assertNull($lostPet->fresh()->last_heartbeat_at, 'registerHeartbeat must not persist on its own');
    }

    public function test_register_heartbeat_bumps_the_counter_by_the_given_renewals(): void
    {
        $lostPet = LostPet::factory()->create(['heartbeats' => 2]);

        $lostPet->registerHeartbeat(6);

        $this->assertSame(8, $lostPet->heartbeats);
    }

    public function test_record_heartbeat_persists_the_stamp(): void
    {
        $foundPet = FoundPet::factory()->create(['heartbeats' => 0, 'last_heartbeat_at' => null]);

        $foundPet->recordHeartbeat();

        $this->assertTrue(now()->equalTo($foundPet->fresh()->last_heartbeat_at));
        $this->assertSame(0, $foundPet->fresh()->heartbeats);
    }

    public function test_last_heartbeat_at_falls_back_to_the_creation_date(): void
    {
        $lostPet = LostPet::factory()->create(['last_heartbeat_at' => null]);
        $lostPet->forceFill(['created_at' => now()->subDays(40)])->save();

        $this->assertTrue(now()->subDays(40)->isSameDay($lostPet->fresh()->lastHeartbeatAt()));
        $this->assertSame(40, $lostPet->fresh()->daysSinceLastHeartbeat());
    }

    public function test_days_since_last_heartbeat_counts_from_the_stamp(): void
    {
        $lostPet = LostPet::factory()->create(['last_heartbeat_at' => now()->subDays(9)]);

        $this->assertSame(9, $lostPet->daysSinceLastHeartbeat());
    }

    public function test_silent_since_scope_finds_posts_without_recent_signals(): void
    {
        $threshold = now()->subDays(30);

        $silent = LostPet::factory()->create(['last_heartbeat_at' => now()->subDays(45)]);
        $recent = LostPet::factory()->create(['last_heartbeat_at' => now()->subDays(2)]);

        $silentIds = LostPet::query()->silentSince($threshold)->pluck('id');

        $this->assertTrue($silentIds->contains($silent->id));
        $this->assertFalse($silentIds->contains($recent->id));
    }

    public function test_silent_since_scope_falls_back_to_creation_date_when_never_stamped(): void
    {
        $threshold = now()->subDays(30);

        $neverStamped = LostPet::factory()->create(['last_heartbeat_at' => null]);
        $neverStamped->forceFill(['created_at' => now()->subDays(60)])->save();

        $freshPost = LostPet::factory()->create(['last_heartbeat_at' => null]);

        $silentIds = LostPet::query()->silentSince($threshold)->pluck('id');

        $this->assertTrue($silentIds->contains($neverStamped->id));
        $this->assertFalse($silentIds->contains($freshPost->id));
    }

    public function test_renewing_a_post_records_a_heartbeat(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create([
            'user_id' => $user->id,
            'heartbeats' => 1,
            'last_heartbeat_at' => now()->subDays(20),
            'status' => PostStatus::EXPIRED->value,
        ]);

        event(new PostRenewed($user, $lostPet->petable, $lostPet));

        $lostPet->refresh();

        $this->assertSame(2, $lostPet->heartbeats);
        $this->assertTrue(now()->equalTo($lostPet->last_heartbeat_at));
    }

    public function test_desisting_a_post_records_a_heartbeat(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create([
            'user_id' => $user->id,
            'last_heartbeat_at' => now()->subDays(20),
        ]);

        $this->actingAs($user)
            ->post(route('pet.desisted.execute', $lostPet->petable), [
                'desisted_body' => 'La familia dejó de buscar.',
            ])
            ->assertOk();

        $lostPet->refresh();

        $this->assertSame(PostStatus::DESISTED->value, $lostPet->status);
        $this->assertTrue(now()->equalTo($lostPet->last_heartbeat_at));
    }

    public function test_checking_the_inbox_records_a_heartbeat_on_open_posts_only(): void
    {
        $user = User::factory()->create();

        $openPost = LostPet::factory()->create([
            'user_id' => $user->id,
            'status' => PostStatus::ACTIVE->value,
            'last_heartbeat_at' => now()->subDays(20),
        ]);

        $closedPost = LostPet::factory()->create([
            'user_id' => $user->id,
            'status' => PostStatus::REUNITED->value,
            'last_heartbeat_at' => now()->subDays(20),
        ]);

        $this->actingAs($user)->get(route('inbox.index'))->assertOk();

        $this->assertTrue(now()->equalTo($openPost->fresh()->last_heartbeat_at));
        $this->assertTrue(now()->subDays(20)->equalTo($closedPost->fresh()->last_heartbeat_at));
    }
}
