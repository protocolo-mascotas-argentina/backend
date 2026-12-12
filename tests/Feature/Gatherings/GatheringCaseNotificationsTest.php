<?php

namespace Tests\Feature\Gatherings;

use App\Enums\NotificationType;
use App\Events\PetAdopted;
use App\Events\PetDeceased;
use App\Events\PetReunited;
use App\Events\PostCheckinAnswered;
use App\Events\PostDesisted;
use App\Events\PostRenewed;
use App\Listeners\NotifyCheckinAnswerInApp;
use App\Listeners\NotifyGatheringsOfClosure;
use App\Listeners\NotifyGatheringsOfRenewal;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Models\NotificationPreference;
use App\Models\Pet;
use App\Models\PetPostMember;
use App\Models\PostCheckin;
use App\Models\User;
use App\Services\Checkin\RecordCheckinAnswer;
use App\Services\Gatherings\GatheringCaseNotifier;
use App\Services\Notifications\NotificationCenter;
use App\Utils\Enums\PostCheckinAnswer;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(GatheringCaseNotifier::class)]
#[CoversClass(NotifyCheckinAnswerInApp::class)]
#[CoversClass(NotifyGatheringsOfRenewal::class)]
#[CoversClass(NotifyGatheringsOfClosure::class)]
class GatheringCaseNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram-bot-api.chat_id' => null]);
    }

    public function test_a_checkin_answer_rings_the_gathering_admin_family_and_staff(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostCase($owner);
        $coManager = $this->coManager($post);
        $admin = $this->gatheringAdminOn($post);
        $moderator = $this->moderator();
        $bystander = User::factory()->create();

        $checkin = $this->checkinFor($post, $owner, ['note' => 'Llamame al 11 5555 5555']);

        app(RecordCheckinAnswer::class)->handle($checkin, PostCheckinAnswer::StillOpen, 'Llamame al 11 5555 5555');

        $this->assertCount(0, $owner->refresh()->notifications, 'the person who answered is not told');
        $this->assertCount(0, $bystander->refresh()->notifications);

        $adminItem = $this->onlyItem($admin);
        $this->assertSame(NotificationType::Gathering, $adminItem->type);
        $this->assertSame('La familia confirmó que sigue buscando', $adminItem->title);
        $this->assertStringContainsString('Rocco', (string) $adminItem->body);
        $this->assertStringNotContainsString('5555', (string) $adminItem->body);
        $this->assertSame(route('pet.profile', $post->petable_id), $adminItem->url);

        $this->assertSame(NotificationType::PostLifecycle, $this->onlyItem($coManager)->type);

        $staffItem = $this->onlyItem($moderator);
        $this->assertSame(NotificationType::ModerationQueue, $staffItem->type);
        $this->assertSame(route('admin.checkins.index'), $staffItem->url);
    }

    public function test_a_closing_answer_uses_the_closing_title(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostCase($owner);
        $admin = $this->gatheringAdminOn($post);

        app(RecordCheckinAnswer::class)->handle($this->checkinFor($post, $owner), PostCheckinAnswer::Closed);

        $item = $this->onlyItem($admin);
        $this->assertSame('La familia respondió el chequeo de estado', $item->title);
        $this->assertStringContainsString(PostCheckinAnswer::Closed->label(), (string) $item->body);
    }

    public function test_someone_wearing_several_hats_is_told_once(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostCase($owner);
        $both = $this->coManager($post);
        $this->gatheringAdminOn($post, $both);
        Permission::findOrCreate('manage posts');
        $both->givePermissionTo('manage posts');

        app(RecordCheckinAnswer::class)->handle($this->checkinFor($post, $owner), PostCheckinAnswer::StillOpen);

        $this->assertCount(1, $both->refresh()->notifications);
    }

    public function test_withdrawn_and_inactive_gatherings_are_not_told(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostCase($owner);
        $withdrawn = $this->gatheringAdminOn($post, status: 'withdrawn');
        $inactive = $this->gatheringAdminOn($post, gatheringActive: false);
        $member = User::factory()->create();
        $post->gatherings()->first()->users()->attach($member->id, ['role' => 'member']);

        app(RecordCheckinAnswer::class)->handle($this->checkinFor($post, $owner), PostCheckinAnswer::StillOpen);

        $this->assertCount(0, $withdrawn->refresh()->notifications);
        $this->assertCount(0, $inactive->refresh()->notifications);
        $this->assertCount(0, $member->refresh()->notifications);
    }

    public function test_found_cases_notify_their_gatherings_too(): void
    {
        $owner = User::factory()->create();
        $post = $this->foundCase($owner);
        $admin = $this->gatheringAdminOn($post);

        app(RecordCheckinAnswer::class)->handle($this->checkinFor($post, $owner), PostCheckinAnswer::StillOpen);

        $this->assertSame(NotificationType::Gathering, $this->onlyItem($admin)->type);
    }

    public function test_a_renewal_rings_the_gathering_admin(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostCase($owner);
        $admin = $this->gatheringAdminOn($post);

        app(NotifyGatheringsOfRenewal::class)->handle(new PostRenewed($owner, post: $post));

        $this->assertSame('Se renovó la publicación de Rocco', $this->onlyItem($admin)->title);
        $this->assertCount(0, $owner->refresh()->notifications);
    }

    public function test_a_quiet_renewal_stays_quiet(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostCase($owner);
        $admin = $this->gatheringAdminOn($post);

        app(NotifyGatheringsOfRenewal::class)->handle(new PostRenewed($owner, post: $post, quiet: true));

        $this->assertCount(0, $admin->refresh()->notifications);
    }

    public function test_a_closure_rings_the_gathering_admin(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostCase($owner);
        $admin = $this->gatheringAdminOn($post);

        app(NotifyGatheringsOfClosure::class)->handle(new PostDesisted($owner, $post->petable, $post));

        $this->assertSame('Se cerró el caso de Rocco', $this->onlyItem($admin)->title);
    }

    public function test_a_deceased_pet_is_announced_discreetly(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostCase($owner);
        $admin = $this->gatheringAdminOn($post);

        app(NotifyGatheringsOfClosure::class)->handle(new PetDeceased($owner, $post->petable, $post));

        $item = $this->onlyItem($admin);
        $this->assertStringNotContainsStringIgnoringCase('falleci', $item->title.' '.$item->body);
    }

    public function test_a_gathering_admin_without_the_type_enabled_is_skipped(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostCase($owner);
        $admin = $this->gatheringAdminOn($post);
        NotificationPreference::create([
            'user_id' => $admin->id,
            'type' => NotificationType::Gathering->value,
            'enabled' => false,
            'muted' => false,
        ]);

        app(NotifyGatheringsOfRenewal::class)->handle(new PostRenewed($owner, post: $post));

        $this->assertCount(0, $admin->refresh()->notifications);
    }

    public function test_the_listeners_are_wired(): void
    {
        Event::fake();

        Event::assertListening(PostCheckinAnswered::class, NotifyCheckinAnswerInApp::class);
        Event::assertListening(PostRenewed::class, NotifyGatheringsOfRenewal::class);
        Event::assertListening(PostDesisted::class, NotifyGatheringsOfClosure::class);
        Event::assertListening(PetDeceased::class, NotifyGatheringsOfClosure::class);
        Event::assertListening(PetAdopted::class, NotifyGatheringsOfClosure::class);
        Event::assertListening(PetReunited::class, NotifyGatheringsOfClosure::class);
    }

    private function onlyItem(User $user): object
    {
        $feed = app(NotificationCenter::class)->feed($user->refresh());
        $this->assertCount(1, $feed);

        return $feed->first();
    }

    private function moderator(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('manage posts');
        $user->givePermissionTo('manage posts');

        return $user;
    }

    private function lostCase(User $owner): LostPet
    {
        $pet = Pet::factory()->create(['name' => 'Rocco']);

        return LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'pet_name' => 'Rocco',
            'user_id' => $owner->id,
            'contact_id' => Contact::factory()->create()->id,
            'status' => PostStatus::ACTIVE->value,
        ]);
    }

    private function foundCase(User $owner): FoundPet
    {
        $pet = Pet::factory()->create(['name' => 'Rocco']);

        return FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner->id,
            'contact_id' => Contact::factory()->create()->id,
            'status' => PostStatus::ACTIVE->value,
        ]);
    }

    private function coManager(LostPet|FoundPet $post): User
    {
        $user = User::factory()->create();

        PetPostMember::factory()->create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->id,
            'user_id' => $user->id,
        ]);

        return $user;
    }

    private function gatheringAdminOn(LostPet|FoundPet $post, ?User $admin = null, string $status = 'active', bool $gatheringActive = true): User
    {
        $admin ??= User::factory()->create();
        $gathering = Gathering::factory()->create(['created_by' => $admin->id, 'is_active' => $gatheringActive]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);
        $post->gatherings()->attach($gathering->id, ['assigned_by' => $admin->id, 'status' => $status, 'assigned_at' => now()]);

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function checkinFor(LostPet|FoundPet $post, User $owner, array $attributes = []): PostCheckin
    {
        return PostCheckin::factory()->create(array_merge([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'pet_id' => $post->petable_id,
            'user_id' => $owner->id,
            'email' => 'familia@example.com',
            'name' => 'Ana',
        ], $attributes));
    }
}
