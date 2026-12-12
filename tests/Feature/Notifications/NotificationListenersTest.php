<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationType;
use App\Events\NewCommentCreated;
use App\Events\PetMatchDetected;
use App\Events\PetReunited;
use App\Events\PostRenewed;
use App\Listeners\NotifyUserOfComment;
use App\Listeners\NotifyUserOfMatch;
use App\Listeners\NotifyUserOfPostRenewal;
use App\Listeners\NotifyUserOfReunion;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\NotificationPreference;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Services\Notifications\NotificationCenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(NotifyUserOfComment::class)]
#[CoversClass(NotifyUserOfMatch::class)]
#[CoversClass(NotifyUserOfPostRenewal::class)]
#[CoversClass(NotifyUserOfReunion::class)]
class NotificationListenersTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_detected_match_notifies_both_owners(): void
    {
        $lostOwner = User::factory()->create();
        $foundOwner = User::factory()->create();

        $comparison = PetComparison::create([
            'lost_pet_id' => LostPet::factory()->create(['user_id' => $lostOwner->id])->id,
            'found_pet_id' => FoundPet::factory()->create(['user_id' => $foundOwner->id])->id,
            'score' => 85,
            'match' => 85,
            'version' => 1,
        ]);

        app(NotifyUserOfMatch::class)->handle(new PetMatchDetected($comparison));

        foreach ([$lostOwner, $foundOwner] as $owner) {
            $notification = $owner->notifications()->sole();
            $this->assertSame(NotificationType::MatchDetected->value, $notification->data['type']);
            $this->assertSame($comparison->url, $notification->data['url']);
        }
    }

    public function test_a_detected_match_skips_owners_who_disabled_the_type(): void
    {
        $lostOwner = User::factory()->create();
        NotificationPreference::factory()->disabled()->create([
            'user_id' => $lostOwner->id,
            'type' => NotificationType::MatchDetected,
        ]);

        $comparison = PetComparison::create([
            'lost_pet_id' => LostPet::factory()->create(['user_id' => $lostOwner->id])->id,
            'found_pet_id' => FoundPet::factory()->create(['user_id' => User::factory()])->id,
            'score' => 85,
            'match' => 85,
            'version' => 1,
        ]);

        app(NotifyUserOfMatch::class)->handle(new PetMatchDetected($comparison));

        $this->assertCount(0, $lostOwner->notifications()->get());
    }

    public function test_a_renewal_notifies_the_owner_as_a_lifecycle_event(): void
    {
        $owner = User::factory()->create();
        $pet = Pet::factory()->create();

        app(NotifyUserOfPostRenewal::class)->handle(new PostRenewed($owner, $pet));

        $notification = $owner->notifications()->sole();
        $this->assertSame(NotificationType::PostLifecycle->value, $notification->data['type']);
        $this->assertStringContainsString($pet->name, $notification->data['body']);
    }

    public function test_a_reunion_notifies_the_owner(): void
    {
        $owner = User::factory()->create();
        $pet = Pet::factory()->create();
        $reunitedPet = ReunitedPet::factory()->create();

        app(NotifyUserOfReunion::class)->handle(new PetReunited($reunitedPet, $pet, $owner));

        $this->assertSame(
            NotificationType::PostLifecycle->value,
            $owner->notifications()->sole()->data['type'],
        );
    }

    public function test_a_comment_notifies_the_pet_owner(): void
    {
        $owner = User::factory()->create();
        $commenter = User::factory()->create();
        $pet = Pet::factory()->create();
        LostPet::factory()->create([
            'user_id' => $owner->id,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
        ]);

        $comment = $pet->commentAsUser($commenter, 'Me parece que la vi por el barrio');

        app(NotifyUserOfComment::class)->handle(new NewCommentCreated($comment, $pet->fresh()));

        $notification = $owner->notifications()->sole();
        $this->assertSame(NotificationType::PostComment->value, $notification->data['type']);
        $this->assertStringContainsString('Me parece que la vi', $notification->data['body']);
    }

    public function test_an_owner_commenting_on_their_own_pet_notifies_nobody(): void
    {
        $owner = User::factory()->create();
        $pet = Pet::factory()->create();
        LostPet::factory()->create([
            'user_id' => $owner->id,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
        ]);

        $comment = $pet->commentAsUser($owner, 'Sigo buscando');

        app(NotifyUserOfComment::class)->handle(new NewCommentCreated($comment, $pet->fresh()));

        $this->assertCount(0, $owner->notifications()->get());
    }

    public function test_lifecycle_notifications_reach_the_bell_feed(): void
    {
        $owner = User::factory()->create(['created_at' => now()->subMonth()]);
        $pet = Pet::factory()->create();

        app(NotifyUserOfPostRenewal::class)->handle(new PostRenewed($owner, $pet));

        $this->assertSame(1, app(NotificationCenter::class)->unreadCount($owner));
    }
}
