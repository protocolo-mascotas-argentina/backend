<?php

namespace Tests\Feature;

use App\Http\Controllers\CommunityController;
use App\Models\Profile;
use App\Models\User;
use App\Services\Community\CommunityMembers;
use App\View\Components\WallMembers;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CommunityMembers::class)]
#[CoversClass(WallMembers::class)]
#[CoversClass(CommunityController::class)]
class WallMembersTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_the_wall_shows_the_member_count_linking_to_the_community(): void
    {
        $expected = CommunityMembers::query()->count();
        Cache::flush();

        $this->get(route('home.full'))
            ->assertOk()
            ->assertSee('data-members-count="'.$expected.'"', false)
            ->assertSee(WallMembers::abbreviate($expected).'</span> miembros', false)
            ->assertSee('href="'.route('community.index').'"', false);
    }

    public function test_only_verified_users_count_as_members(): void
    {
        $before = CommunityMembers::query()->count();

        User::factory()->create();
        User::factory()->unverified()->create();

        $this->assertSame($before + 1, app(CommunityMembers::class)->count());
    }

    public function test_the_count_is_cached(): void
    {
        $counted = app(CommunityMembers::class)->count();

        User::factory()->create();

        $this->assertSame($counted, app(CommunityMembers::class)->count());
    }

    public function test_faces_put_the_newest_member_first_then_the_most_recently_active(): void
    {
        $quiet = $this->memberWithFace('quiet', registered: now()->subYears(2), seen: now()->subMonth());
        $active = collect(range(CommunityMembers::FACES - 1, 1))
            ->map(fn (int $minutes): User => $this->memberWithFace('active'.$minutes, registered: now()->subYears(2), seen: now()->addMinutes($minutes)));
        $newest = $this->memberWithFace('newest', registered: now()->addMinute(), seen: now()->addMinutes(CommunityMembers::FACES + 5));

        $faces = app(CommunityMembers::class)->faces();

        $this->assertCount(CommunityMembers::FACES, $faces);
        $this->assertSame(
            [$newest->username, ...$active->pluck('username')->all()],
            array_column($faces, 'username'),
        );
        $this->assertSame('https://example.com/'.$newest->username.'.jpg', $faces[0]['avatar']);
        $this->assertNotContains($quiet->username, array_column($faces, 'username'));
    }

    public function test_members_without_a_picture_a_public_profile_or_a_verified_email_are_not_faces(): void
    {
        $future = now()->addMinutes(10);

        $noPicture = $this->memberWithFace('nopicture', registered: $future, seen: $future, avatar: null);
        $private = $this->memberWithFace('private', registered: $future, seen: $future, public: false);
        $unverified = $this->memberWithFace('unverified', registered: $future, seen: $future, verified: false);

        $usernames = array_column(app(CommunityMembers::class)->faces(), 'username');

        $this->assertNotContains($noPicture->username, $usernames);
        $this->assertNotContains($private->username, $usernames);
        $this->assertNotContains($unverified->username, $usernames);
    }

    public function test_the_wall_renders_the_face_stack(): void
    {
        $member = $this->memberWithFace('stacked', registered: now()->addMinute(), seen: now()->addMinute());
        foreach (range(2, CommunityMembers::FACES) as $minutes) {
            $this->memberWithFace('stacked'.$minutes, registered: now()->subYear(), seen: now()->addMinutes($minutes));
        }

        $response = $this->get(route('home.full'))
            ->assertOk()
            ->assertSee('alt="@'.$member->username.'"', false);

        $this->assertSame(CommunityMembers::FACES, substr_count($response->getContent(), 'h-6 w-6 rounded-full bg-base-200 object-cover'));
    }

    public function test_the_line_is_text_only_without_enough_faces(): void
    {
        $this->blade('<x-wall-members :count="42" :faces="[]" />')
            ->assertSee('42</span> miembros', false)
            ->assertDontSee('<img', false);
    }

    public function test_the_community_listing_only_shows_verified_members(): void
    {
        $verified = User::factory()->create([
            'username' => 'verificada'.fake()->unique()->numberBetween(1000, 9999),
            'last_seen' => now()->addMinutes(2),
        ]);
        $unverified = User::factory()->unverified()->create([
            'username' => 'sinverificar'.fake()->unique()->numberBetween(1000, 9999),
            'last_seen' => now()->addMinutes(3),
        ]);

        $response = $this->get(route('community.index'))->assertOk();

        $this->assertSame(CommunityMembers::query()->count(), $response->viewData('totalMembers'));
        $usernames = collect($response->viewData('users')->items())->pluck('username');
        $this->assertContains($verified->username, $usernames);
        $this->assertNotContains($unverified->username, $usernames);
    }

    private function memberWithFace(
        string $username,
        \DateTimeInterface $registered,
        \DateTimeInterface $seen,
        ?string $avatar = 'default',
        bool $public = true,
        bool $verified = true,
    ): User {
        $username .= fake()->unique()->numberBetween(1000, 9999);

        $user = User::factory()->create([
            'username' => $username,
            'avatar' => $avatar === 'default' ? 'https://example.com/'.$username.'.jpg' : $avatar,
            'email_verified_at' => $verified ? now() : null,
            'last_seen' => $seen,
        ]);
        $user->forceFill(['created_at' => $registered])->save();

        Profile::create([
            'user_id' => $user->id,
            'name' => 'Ana',
            'lastname' => 'López',
            'is_public' => $public,
        ]);

        return $user;
    }
}
