<?php

namespace Tests\Feature;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Profile;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Dashboard\PostVisitors;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(PostVisitors::class)]
class DashboardPostVisitorsTest extends TestCase
{
    use RefreshDatabase;

    protected function member(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['email_verified_at' => now()], $attributes));
    }

    protected function publicMember(array $attributes = []): User
    {
        $user = $this->member($attributes);

        Profile::create([
            'user_id' => $user->id,
            'name' => 'Marta',
            'lastname' => 'Gonzalez',
            'is_public' => true,
        ]);

        return $user->fresh('profile');
    }

    protected function lostPet(User $owner, array $attributes = []): LostPet
    {
        return LostPet::factory()->create(array_merge([
            'user_id' => $owner->id,
            'status' => PostStatus::ACTIVE->value,
        ], $attributes));
    }

    protected function visit(LostPet|FoundPet|SeenPet $post, User $visitor): void
    {
        activity(PostVisitors::LOG_NAME)
            ->causedBy($visitor)
            ->performedOn($post->petable)
            ->log(PostVisitors::DESCRIPTION);
    }

    /**
     * @return array{faces: Collection<int, User>, total: int}
     */
    protected function visitorsOnPanel(User $owner): array
    {
        return $this->actingAs($owner)->get(route('dashboard'))->assertOk()->viewData('posts')[0]['visitors'];
    }

    public function test_opening_the_pet_profile_counts_as_a_visit(): void
    {
        $owner = $this->member();
        $post = $this->lostPet($owner);
        $visitor = $this->member();

        $this->actingAs($visitor)->get(route('pet.profile', $post->petable_id))->assertOk();

        $visitors = app(PostVisitors::class)->for($post);

        $this->assertSame(1, $visitors['total']);
        $this->assertSame($visitor->id, $visitors['faces']->first()->id);
    }

    public function test_the_family_panel_shows_distinct_visitors_of_each_post(): void
    {
        $owner = $this->member();
        $post = $this->lostPet($owner);
        $first = $this->member();
        $second = $this->member();

        $this->visit($post, $first);
        $this->visit($post, $first);
        $this->visit($post, $second);

        $visitors = $this->visitorsOnPanel($owner);

        $this->assertSame(2, $visitors['total']);
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $visitors['faces']->pluck('id')->all());
    }

    public function test_the_transit_panel_shows_visitors_too(): void
    {
        $owner = $this->member();
        $post = FoundPet::factory()->create(['user_id' => $owner->id, 'status' => PostStatus::ACTIVE->value]);
        $visitor = $this->member();

        $this->visit($post, $visitor);

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 miembro visitó tu publicación')
            ->assertSee('data-face="'.$visitor->id.'"', false);
    }

    public function test_the_owner_banned_and_anonymized_accounts_are_left_out(): void
    {
        $owner = $this->member();
        $post = $this->lostPet($owner);

        $this->visit($post, $owner);
        $this->visit($post, $this->member(['banned_at' => now()]));
        $this->visit($post, $this->member(['anonymized_at' => now()]));

        $this->assertSame(0, $this->visitorsOnPanel($owner)['total']);
    }

    public function test_visits_before_the_post_was_published_do_not_count(): void
    {
        $owner = $this->member();
        $post = $this->lostPet($owner);
        $visitor = $this->member();

        $this->visit($post, $visitor);
        Activity::query()->update(['created_at' => $post->created_at->copy()->subDay()]);

        $this->assertSame(0, $this->visitorsOnPanel($owner)['total']);
    }

    public function test_other_activity_on_the_pet_is_not_a_visit(): void
    {
        $owner = $this->member();
        $post = $this->lostPet($owner);

        activity(PostVisitors::LOG_NAME)
            ->causedBy($this->member())
            ->performedOn($post->petable)
            ->log('visualizó el panel de seguimiento de mascota');

        $this->assertSame(0, $this->visitorsOnPanel($owner)['total']);
    }

    public function test_private_visitors_count_and_show_as_initials_without_a_link(): void
    {
        $owner = $this->member();
        $post = $this->lostPet($owner);
        $private = $this->member(['username' => 'privado_zq7']);

        $this->visit($post, $private);

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-face="'.$private->id.'"', false)
            ->assertSee('alt="Avatar de Miembro"', false)
            ->assertDontSee(route('user.profile.public', 'privado_zq7'))
            ->assertDontSee('privado_zq7');
    }

    public function test_faces_are_capped_and_the_rest_fold_into_the_counter(): void
    {
        $owner = $this->member();
        $post = $this->lostPet($owner);

        foreach (range(1, PostVisitors::FACES + 3) as $ignored) {
            $this->visit($post, $this->member());
        }

        $visitors = $this->visitorsOnPanel($owner);

        $this->assertSame(PostVisitors::FACES + 3, $visitors['total']);
        $this->assertCount(PostVisitors::FACES, $visitors['faces']);
    }

    public function test_public_visitors_with_a_picture_come_first(): void
    {
        $owner = $this->member();
        $post = $this->lostPet($owner);
        $plain = $this->member();
        $pictured = $this->publicMember(['avatar' => 'https://example.com/face.jpg']);

        $this->visit($post, $pictured);
        $this->visit($post, $plain);

        $this->assertSame($pictured->id, $this->visitorsOnPanel($owner)['faces']->first()->id);
    }

    public function test_no_visitors_renders_no_strip(): void
    {
        $owner = $this->member();
        $this->lostPet($owner);

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-post-visitors', false);
    }

    public function test_the_pet_profile_shows_its_visitors_to_anyone(): void
    {
        $owner = $this->member();
        $post = $this->publishedLostPet($owner);
        $this->visit($post, $this->publicMember());
        $this->visit($post, $this->member());
        $this->visit($post, $owner);

        $this->get(route('pet.profile', $post->petable_id))
            ->assertOk()
            ->assertSee('data-profile-visitors', false)
            ->assertSee('2 miembros visitaron esta publicación desde que se publicó');
    }

    public function test_the_pet_profile_hides_the_bar_without_visitors(): void
    {
        $post = $this->publishedLostPet($this->member());

        $this->get(route('pet.profile', $post->petable_id))
            ->assertOk()
            ->assertDontSee('data-profile-visitors', false);
    }

    public function test_a_sighting_profile_shows_its_visitors_too(): void
    {
        $post = SeenPet::factory()->create(['user_id' => $this->member()->id, 'status' => PostStatus::ACTIVE->value]);
        $this->visit($post, $this->publicMember());

        $this->assertSame(1, app(PostVisitors::class)->for($post)['total']);
    }

    public function test_the_search_report_shows_the_visitors_to_the_owner(): void
    {
        $owner = $this->member();
        $post = $this->publishedLostPet($owner, []);
        $this->visit($post, $this->publicMember());

        $this->actingAs($owner)->get(route('pet.search-report.show', $post->petable_id))
            ->assertOk()
            ->assertSee('data-profile-visitors', false)
            ->assertSee('1 miembro visitó esta publicación desde que se publicó');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function publishedLostPet(User $owner, array $attributes = []): LostPet
    {
        return $this->lostPet($owner, array_merge([
            'expires_at' => now()->addDays(30),
        ], $attributes));
    }
}
