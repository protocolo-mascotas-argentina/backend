<?php

namespace Tests\Feature;

use App\Enums\ReputationLevel;
use App\Http\Controllers\CommunityController;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CommunityController::class)]
class CommunityControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('community-users');
    }

    private function memberWithProfile(): User
    {
        $user = User::factory()->create([
            'username' => 'rescatista'.fake()->unique()->numberBetween(1000, 9999),
            'name' => 'Marta Gonzalez',
        ]);

        Profile::create([
            'user_id' => $user->id,
            'name' => 'Marta',
            'lastname' => 'Gonzalez',
            'role' => 'Rescatista',
            'location' => 'Rosario',
            'is_public' => true,
            'is_verified' => true,
        ]);

        return $user->fresh('profile');
    }

    public function test_it_renders_the_community_listing(): void
    {
        $user = $this->memberWithProfile();

        $this->get(route('community.index'))
            ->assertOk()
            ->assertViewIs('community.index')
            ->assertSee('Miembros de la comunidad')
            ->assertSee('@'.$user->username);
    }

    public function test_members_are_sorted_by_paw_score_recent_activity_and_age(): void
    {
        $member = fn (string $username, array $attributes): User => User::factory()->create(['username' => $username, ...$attributes]);

        $neutral = $member('zz-neutral', ['reputation_level' => ReputationLevel::Neutral, 'created_at' => now()->subDay()]);
        $restricted = $member('zz-restricted', ['reputation_level' => ReputationLevel::Restricted, 'reputation_score' => -50, 'last_seen' => now()]);
        $bronzeYoung = $member('zz-bronze-young', ['reputation_level' => ReputationLevel::Bronze, 'reputation_score' => 10, 'created_at' => now()->subMonth()]);
        $bronzeOld = $member('zz-bronze-old', ['reputation_level' => ReputationLevel::Bronze, 'reputation_score' => 10, 'created_at' => now()->subYears(2)]);
        $bronzeActive = $member('zz-bronze-active', ['reputation_level' => ReputationLevel::Bronze, 'reputation_score' => 10, 'last_seen' => now()->subHour()]);
        $bronzeHigh = $member('zz-bronze-high', ['reputation_level' => ReputationLevel::Bronze, 'reputation_score' => 20]);
        $silver = $member('zz-silver', ['reputation_level' => ReputationLevel::Silver, 'reputation_score' => 40]);
        $gold = $member('zz-gold', ['reputation_level' => ReputationLevel::Gold, 'reputation_score' => 30]);

        $usernames = $this->get(route('community.index'))
            ->assertOk()
            ->viewData('users')
            ->getCollection()
            ->pluck('username')
            ->filter(fn (?string $username): bool => str_starts_with((string) $username, 'zz-'))
            ->values()
            ->all();

        $this->assertSame([
            $gold->username, $silver->username, $bronzeHigh->username, $bronzeActive->username,
            $bronzeOld->username, $bronzeYoung->username, $restricted->username, $neutral->username,
        ], $usernames, 'A restriction never shows in the ordering: it sorts like any account without history.');
    }

    public function test_guests_do_not_see_member_personal_details(): void
    {
        $user = $this->memberWithProfile();

        $response = $this->get(route('community.index'));

        $response->assertOk()
            ->assertSee('@'.$user->username)
            ->assertDontSee('Marta G.')
            ->assertDontSee('Rosario')
            ->assertSee('Perfil visible para miembros');
    }

    public function test_authenticated_users_see_member_personal_details(): void
    {
        $user = $this->memberWithProfile();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('community.index'));

        $response->assertOk()
            ->assertSee('Marta G.')
            ->assertSee('Rosario')
            ->assertSee('Rescatista')
            ->assertDontSee('Perfil visible para miembros');
    }

    public function test_avatar_falls_back_to_social_picture_then_generated_image(): void
    {
        $withSocialAvatar = User::factory()->create([
            'username' => 'social'.fake()->unique()->numberBetween(1000, 9999),
            'avatar' => 'https://lh3.googleusercontent.com/a/social-avatar',
        ]);

        $withoutAnything = User::factory()->create([
            'username' => 'sinfoto'.fake()->unique()->numberBetween(1000, 9999),
            'avatar' => null,
        ]);

        $this->assertSame('https://lh3.googleusercontent.com/a/social-avatar', $withSocialAvatar->avatarUrl());
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $withoutAnything->avatarUrl());

        $this->get(route('community.index'))
            ->assertOk()
            ->assertSee('https://lh3.googleusercontent.com/a/social-avatar', false);
    }

    public function test_private_profiles_are_not_linked(): void
    {
        $user = User::factory()->create([
            'username' => 'privado'.fake()->unique()->numberBetween(1000, 9999),
        ]);

        Profile::create([
            'user_id' => $user->id,
            'name' => 'Privado',
            'lastname' => 'Perfil',
            'is_public' => false,
        ]);

        $this->get(route('community.index'))
            ->assertOk()
            ->assertDontSee(route('user.profile.public', $user->username));
    }
}
