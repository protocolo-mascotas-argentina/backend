<?php

namespace Tests\Feature\Velitas;

use App\Enums\RenewalVerdict;
use App\Events\PostRenewed;
use App\Http\Controllers\PetVelitaController;
use App\Listeners\LightVelitaOnCheckin;
use App\Listeners\RenewPost;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPostMember;
use App\Models\PostCheckin;
use App\Models\PostVelita;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Checkin\RecordCheckinAnswer;
use App\Services\Renewal\RenewalEligibility;
use App\Services\Velitas\Velitas;
use App\Settings\VelitaSettings;
use App\Utils\Enums\PostCheckinAnswer;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(Velitas::class)]
#[CoversClass(PetVelitaController::class)]
#[CoversClass(RenewalEligibility::class)]
#[CoversClass(LightVelitaOnCheckin::class)]
class VelitasTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app(VelitaSettings::class)->fill([
            'enabled' => true,
            'burnHours' => 48,
            'cooldownHours' => 24,
            'bumpHours' => 24,
        ])->save();
    }

    private function lostPost(array $attributes = []): LostPet
    {
        return LostPet::factory()->create(array_merge([
            'pet_name' => 'Toby',
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'bumped_at' => now()->subDays(3),
        ], $attributes));
    }

    private function coManager(LostPet|FoundPet $post): User
    {
        return PetPostMember::factory()->create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->id,
        ])->user;
    }

    private function light(User $user, LostPet|FoundPet|SeenPet $post): TestResponse
    {
        return $this->actingAs($user)->post(route('pet.velitas.store', $post->petable_id));
    }

    public function test_the_holder_lights_a_velita_and_the_case_moves_up_the_wall(): void
    {
        $post = $this->lostPost();

        $this->light($post->user, $post)
            ->assertRedirect(route('pet.profile', $post->petable_id).'#velitas')
            ->assertSessionHas('success')
            ->assertSessionHas('velita_lit', true);

        $velita = PostVelita::query()->forPost($post)->sole();
        $this->assertSame($post->user_id, $velita->user_id);
        $this->assertEqualsWithDelta(48 * 3600, $velita->lit_at->diffInSeconds($velita->burns_out_at), 2);
        $this->assertTrue($post->fresh()->bumped_at->isAfter(now()->subMinute()));
    }

    public function test_strangers_and_guests_cannot_light_one(): void
    {
        $post = $this->lostPost();

        $this->post(route('pet.velitas.store', $post->petable_id))->assertRedirect(route('login'));
        $this->light(User::factory()->create(), $post)->assertForbidden();

        $this->assertSame(0, PostVelita::query()->count());
    }

    public function test_nothing_is_reachable_while_velitas_are_switched_off(): void
    {
        app(VelitaSettings::class)->fill(['enabled' => false])->save();
        $post = $this->lostPost();

        $this->light($post->user, $post)->assertNotFound();
    }

    public function test_sightings_never_carry_velitas(): void
    {
        $post = SeenPet::factory()->create();

        $this->light($post->user ?? User::factory()->create(), $post)->assertNotFound();
    }

    public function test_each_person_adds_one_per_day_so_a_family_can_keep_several_lit(): void
    {
        $post = $this->lostPost();
        $member = $this->coManager($post);

        $this->light($post->user, $post)->assertSessionHas('success');
        $this->light($post->user, $post)->assertSessionHas('error');
        $this->light($member, $post)->assertSessionHas('success');

        $this->assertSame(2, PostVelita::query()->forPost($post)->lit()->count());

        $this->travel(25)->hours();

        $this->light($post->user, $post)->assertSessionHas('success');
        $this->assertSame(3, PostVelita::query()->forPost($post)->lit()->count());
    }

    public function test_the_wall_bump_happens_at_most_once_per_window_whoever_lights(): void
    {
        $post = $this->lostPost();
        $member = $this->coManager($post);

        $this->light($post->user, $post);
        $firstBump = $post->fresh()->bumped_at;

        $this->travel(2)->hours();
        $this->light($member, $post);

        $this->assertTrue($post->fresh()->bumped_at->equalTo($firstBump));
    }

    public function test_a_velita_renews_a_post_that_is_due_quietly(): void
    {
        Event::fake([PostRenewed::class]);
        $post = $this->lostPost(['expires_at' => now()->addDays(5)]);

        $this->light($post->user, $post)->assertSessionHas('success');

        Event::assertDispatched(PostRenewed::class, fn (PostRenewed $event): bool => $event->quiet && $event->post->is($post));
    }

    public function test_a_post_with_time_left_is_not_renewed(): void
    {
        Event::fake([PostRenewed::class]);
        $post = $this->lostPost(['expires_at' => now()->addDays(30)]);

        $this->light($post->user, $post);

        Event::assertNotDispatched(PostRenewed::class);
    }

    public function test_a_quiet_renewal_skips_the_staff_telegram(): void
    {
        Notification::fake();
        $post = $this->lostPost(['expires_at' => now()->addDays(5)]);

        app(RenewPost::class)->handle(new PostRenewed($post->user, $post->petable, $post, quiet: true));

        Notification::assertNothingSent();
        $this->assertTrue($post->fresh()->expires_at->isAfter(now()->addDays(10)));
    }

    public function test_a_recently_expired_post_comes_back_to_life(): void
    {
        $post = $this->lostPost(['status' => PostStatus::EXPIRED->value, 'expires_at' => now()->subDay()]);

        $this->light($post->user, $post)->assertSessionHas('success');

        $post->refresh();
        $this->assertSame(PostStatus::ACTIVE->value, $post->status);
        $this->assertTrue($post->expires_at->isFuture());
    }

    public function test_a_post_that_needs_a_paid_reactivation_is_sent_to_the_extras_page(): void
    {
        $post = $this->lostPost([
            'status' => PostStatus::EXPIRED->value,
            'expires_at' => now()->subDays(10),
        ]);

        $this->light($post->user, $post)
            ->assertRedirect(route('pet.extras.show', [$post->petable_id, 'desde' => 'velita']));

        $this->assertSame(0, PostVelita::query()->count());
    }

    public function test_closed_cases_take_no_velitas(): void
    {
        $post = $this->lostPost(['status' => PostStatus::REUNITED->value]);

        $this->light($post->user, $post)->assertSessionHas('error');

        $this->assertSame(0, PostVelita::query()->count());
    }

    public function test_found_posts_take_velitas_too(): void
    {
        $post = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'expires_at' => now()->addDays(30)]);

        $this->light($post->user, $post)->assertSessionHas('success');

        $this->assertSame(1, PostVelita::query()->forPost($post)->count());
    }

    public function test_lighting_answers_a_pending_checkin(): void
    {
        $post = $this->lostPost();
        $checkin = PostCheckin::factory()->create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->id,
            'pet_id' => $post->petable_id,
            'user_id' => $post->user_id,
            'sent_at' => now(),
            'expires_at' => now()->addDays(7),
        ]);

        $this->light($post->user, $post);

        $checkin->refresh();
        $this->assertSame(PostCheckinAnswer::StillOpen, $checkin->answer);
        $this->assertSame(1, PostVelita::query()->count());
    }

    public function test_answering_still_searching_to_a_checkin_lights_a_velita(): void
    {
        $post = $this->lostPost();
        $checkin = PostCheckin::factory()->create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->id,
            'pet_id' => $post->petable_id,
            'user_id' => $post->user_id,
            'sent_at' => now(),
            'expires_at' => now()->addDays(7),
        ]);

        app(RecordCheckinAnswer::class)->handle($checkin, PostCheckinAnswer::StillOpen);

        $this->assertSame($post->user_id, PostVelita::query()->forPost($post)->sole()->user_id);
    }

    public function test_renewal_eligibility_follows_the_single_rule(): void
    {
        $eligibility = app(RenewalEligibility::class);

        $this->assertSame(RenewalVerdict::StillCurrent, $eligibility->verdict($this->lostPost(['expires_at' => now()->addDays(20)])));
        $this->assertSame(RenewalVerdict::Renewable, $eligibility->verdict($this->lostPost(['expires_at' => now()->addDays(5)])));
        $this->assertSame(RenewalVerdict::Reunited, $eligibility->verdict($this->lostPost(['status' => PostStatus::REUNITED->value])));
        $this->assertSame(RenewalVerdict::NeedsPayment, $eligibility->verdict($this->lostPost(['expires_at' => now()->subDays(10)])));
    }
}
