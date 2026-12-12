<?php

namespace Tests\Feature;

use App\Http\Controllers\LocalNetwork\JoinLocalNetworkController;
use App\Http\Controllers\LocalNetwork\LocalNetworkMissionController;
use App\Http\Controllers\LocalNetwork\PetLocalNetworkController;
use App\Mail\LocalNetworkInviteEmail;
use App\Models\FoundPet;
use App\Models\LocalNetwork;
use App\Models\LocalNetworkInvite;
use App\Models\LocalNetworkMember;
use App\Models\LocalNetworkMission;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\LocalNetwork\InviteEligibility;
use App\Services\LocalNetwork\JoinNetwork;
use App\Services\LocalNetwork\NetworkSeedException;
use App\Services\LocalNetwork\ResolveNetworkSeed;
use App\Services\LocalNetwork\SeedNetworkFromCase;
use App\Services\LocalNetwork\SendNetworkInvites;
use App\Services\LocalNetwork\SuggestNetworkParticipants;
use App\Utils\Enums\LocalNetworkInviteStatus;
use App\Utils\Enums\LocalNetworkMemberRole;
use App\Utils\Enums\LocalNetworkMemberStatus;
use App\Utils\Enums\LocalNetworkOrigin;
use App\Utils\Enums\LocalNetworkStatus;
use App\Utils\Enums\PostStatus;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetLocalNetworkController::class)]
#[CoversClass(JoinLocalNetworkController::class)]
#[CoversClass(LocalNetworkMissionController::class)]
#[CoversClass(ResolveNetworkSeed::class)]
#[CoversClass(SeedNetworkFromCase::class)]
#[CoversClass(SuggestNetworkParticipants::class)]
#[CoversClass(InviteEligibility::class)]
#[CoversClass(JoinNetwork::class)]
class LocalNetworkFromCaseTest extends TestCase
{
    use DatabaseTransactions;

    /** Ushuaia: far from every factory default, so no stray rows fall inside the radius. */
    private const LAT = -54.8019;

    private const LNG = -68.3030;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('recaptcha.enabled', false);
        Mail::fake();
    }

    private function nearbyLocation(float $offset = 0.001): Location
    {
        return Location::factory()->create([
            'lat' => self::LAT + $offset,
            'lng' => self::LNG + $offset,
            'zone' => 'Centro',
            'city' => 'Ushuaia',
        ]);
    }

    private function lostCase(?User $owner = null, array $attributes = []): LostPet
    {
        return LostPet::factory()->create([
            'user_id' => ($owner ?? User::factory()->create())->id,
            'location_id' => $this->nearbyLocation(0)->id,
            'status' => PostStatus::ACTIVE->value,
            ...$attributes,
        ]);
    }

    private function reunitedNeighbor(): User
    {
        $user = User::factory()->create(['name' => 'Lucía Pérez']);

        LostPet::factory()->create([
            'user_id' => $user->id,
            'location_id' => $this->nearbyLocation()->id,
            'status' => PostStatus::REUNITED->value,
        ]);

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('manage local networks');
        $user->givePermissionTo('manage local networks');

        return $user;
    }

    private function seedNetwork(LostPet $case, LocalNetworkOrigin $origin = LocalNetworkOrigin::Admin): LocalNetwork
    {
        $seed = app(ResolveNetworkSeed::class)->handle($case->petable);

        return app(SeedNetworkFromCase::class)->handle($seed, $case->user, $origin);
    }

    public function test_seed_is_filled_in_from_the_case(): void
    {
        $case = $this->lostCase();

        $seed = app(ResolveNetworkSeed::class)->handle($case->petable);

        $this->assertSame('Red Local Centro', $seed->name);
        $this->assertSame(config('biz.local_network.default_radius_km'), $seed->radiusKm);
        $this->assertEqualsWithDelta(self::LAT, $seed->lat, 0.0001);
        $this->assertNull($seed->coveringNetwork);
    }

    public function test_sightings_cannot_seed_a_network(): void
    {
        $sighting = SeenPet::factory()->create(['location_id' => $this->nearbyLocation()->id]);

        $this->expectException(NetworkSeedException::class);

        app(ResolveNetworkSeed::class)->handle($sighting->petable);
    }

    public function test_seeding_creates_the_network_its_case_and_missions(): void
    {
        $case = $this->lostCase();

        $network = $this->seedNetwork($case);

        $this->assertSame(LocalNetworkStatus::Active, $network->status);
        $this->assertDatabaseHas('local_network_cases', ['local_network_id' => $network->id, 'pet_id' => $case->petable_id]);
        $this->assertSame(3, $network->missions()->where('pet_id', $case->petable_id)->count());
        $this->assertStringNotContainsString((string) $case->location->street, $network->missions()->first()->title);
    }

    public function test_seeding_twice_is_idempotent(): void
    {
        $case = $this->lostCase();

        $first = $this->seedNetwork($case);
        $second = $this->seedNetwork($case);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $first->cases()->count());
        $this->assertSame(3, $first->missions()->count());
    }

    public function test_a_case_inside_an_open_network_joins_it_instead_of_creating_another(): void
    {
        $existing = LocalNetwork::factory()->create([
            'center_lat' => self::LAT,
            'center_lng' => self::LNG,
            'radius_km' => 5,
            'status' => LocalNetworkStatus::Active,
        ]);
        $case = $this->lostCase();

        $network = $this->seedNetwork($case);

        $this->assertSame($existing->id, $network->id);
        $this->assertSame(1, LocalNetwork::query()->where('center_lat', self::LAT)->count());
    }

    public function test_found_cases_get_their_own_missions(): void
    {
        $found = FoundPet::factory()->create([
            'location_id' => $this->nearbyLocation(0)->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $seed = app(ResolveNetworkSeed::class)->handle($found->petable);
        $network = app(SeedNetworkFromCase::class)->handle($seed, $found->user, LocalNetworkOrigin::Admin);

        $this->assertTrue($network->missions()->where('template', 'ask_neighbors')->exists());
        $this->assertFalse($network->missions()->where('template', 'check_vets')->exists());
    }

    public function test_suggestions_split_helpers_from_families_still_searching(): void
    {
        $helper = $this->reunitedNeighbor();
        $searching = User::factory()->create();
        LostPet::factory()->create([
            'user_id' => $searching->id,
            'location_id' => $this->nearbyLocation()->id,
            'status' => PostStatus::ACTIVE->value,
        ]);
        $farAway = User::factory()->create();
        LostPet::factory()->create([
            'user_id' => $farAway->id,
            'location_id' => Location::factory()->create(['lat' => -24.78, 'lng' => -65.41])->id,
            'status' => PostStatus::REUNITED->value,
        ]);

        $suggestions = app(SuggestNetworkParticipants::class)->handle(self::LAT, self::LNG, 3);

        $this->assertSame([$helper->id], $suggestions['helpers']->pluck('user_id')->all());
        $this->assertSame([$searching->id], $suggestions['beneficiaries']->pluck('user_id')->all());
        $this->assertSame('Lucía', $suggestions['helpers']->first()['first_name']);
    }

    public function test_suggestions_skip_recently_invited_opted_out_and_declined_people(): void
    {
        $case = $this->lostCase();
        $network = $this->seedNetwork($case);

        $recentlyInvited = $this->reunitedNeighbor();
        LocalNetworkInvite::factory()->create(['user_id' => $recentlyInvited->id, 'email' => $recentlyInvited->email, 'sent_at' => now()->subDays(3)]);

        $optedOut = $this->reunitedNeighbor();
        $optedOut->forceFill(['local_network_invites_opted_out_at' => now()])->save();

        $declined = $this->reunitedNeighbor();
        LocalNetworkInvite::factory()->create([
            'local_network_id' => $network->id,
            'user_id' => $declined->id,
            'email' => $declined->email,
            'status' => LocalNetworkInviteStatus::Declined,
            'sent_at' => now()->subDays(90),
        ]);

        $eligible = $this->reunitedNeighbor();

        $helpers = app(SuggestNetworkParticipants::class)->forNetwork($network)['helpers']->pluck('user_id')->all();

        $this->assertSame([$eligible->id], $helpers);
    }

    public function test_owner_sees_counts_and_first_names_but_never_emails(): void
    {
        $owner = User::factory()->create();
        $case = $this->lostCase($owner);
        $helper = $this->reunitedNeighbor();

        $this->actingAs($owner)
            ->get(route('pet.local-network.show', $case->petable))
            ->assertOk()
            ->assertSee('Red Local Centro')
            ->assertSee('Lucía')
            ->assertDontSee($helper->email)
            ->assertSee('Cómo funciona', false);
    }

    public function test_only_the_owner_can_start_a_network_from_the_case(): void
    {
        $case = $this->lostCase();

        $this->actingAs(User::factory()->create())
            ->get(route('pet.local-network.show', $case->petable))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('pet.local-network.store', $case->petable))
            ->assertForbidden();
    }

    public function test_owner_creates_a_forming_network_and_invites_only_suggested_people(): void
    {
        $owner = User::factory()->create();
        $case = $this->lostCase($owner);
        $helper = $this->reunitedNeighbor();
        $stranger = User::factory()->create();

        $response = $this->actingAs($owner)->post(route('pet.local-network.store', $case->petable), [
            'user_ids' => [$helper->id, $stranger->id],
        ]);

        $network = LocalNetwork::query()->latest('id')->first();

        $response->assertRedirect(route('local-network.show', $network));
        $this->assertSame(LocalNetworkStatus::Forming, $network->status);
        $this->assertSame(LocalNetworkOrigin::Owner, $network->origin);
        $this->assertSame(LocalNetworkMemberRole::Initiator, $network->memberFor($owner)->role);
        $this->assertDatabaseHas('local_network_invites', ['local_network_id' => $network->id, 'user_id' => $helper->id]);
        $this->assertDatabaseMissing('local_network_invites', ['local_network_id' => $network->id, 'user_id' => $stranger->id]);
        Mail::assertSent(LocalNetworkInviteEmail::class, 1);
    }

    public function test_invites_respect_the_monthly_cap(): void
    {
        $case = $this->lostCase();
        $network = $this->seedNetwork($case);
        $user = User::factory()->create();
        LocalNetworkInvite::factory()->create(['user_id' => $user->id, 'email' => $user->email, 'sent_at' => now()->subDays(10)]);

        $sent = app(SendNetworkInvites::class)->handle($network, [$user->id], [], $this->admin());

        $this->assertSame(0, $sent);
    }

    public function test_admin_creates_a_network_from_an_mmn(): void
    {
        $case = $this->lostCase();

        $this->actingAs($this->admin())
            ->post(route('admin.local-networks.from-case'), ['mmn' => 'MMN '.$case->petable_id])
            ->assertRedirect();

        $network = LocalNetwork::query()->latest('id')->first();
        $this->assertSame(LocalNetworkStatus::Active, $network->status);
        $this->assertSame(LocalNetworkOrigin::Admin, $network->origin);
        $this->assertNull($network->memberFor($case->user));
    }

    public function test_admin_from_case_rejects_unknown_codes(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.local-networks.from-case'), ['mmn' => 'MMN 999999999'])
            ->assertSessionHasErrors('mmn');
    }

    public function test_admin_show_lists_suggestions_with_full_details_and_health(): void
    {
        $case = $this->lostCase();
        $network = $this->seedNetwork($case);
        $helper = $this->reunitedNeighbor();

        $this->actingAs($this->admin())
            ->get(route('admin.local-networks.show', $network))
            ->assertOk()
            ->assertSee($helper->email)
            ->assertSee('Sugeridos')
            ->assertSee('Misiones hechas');
    }

    public function test_admin_can_approve_and_close_a_network(): void
    {
        $network = LocalNetwork::factory()->create(['status' => LocalNetworkStatus::Forming]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.local-networks.approve', $network))->assertRedirect();
        $this->assertSame(LocalNetworkStatus::Active, $network->refresh()->status);

        $this->actingAs($admin)->post(route('admin.local-networks.close', $network))->assertRedirect();
        $this->assertSame(LocalNetworkStatus::Closed, $network->refresh()->status);

        $this->get(route('local-network.join.show', $network))->assertNotFound();
    }

    public function test_forming_network_page_is_reachable_but_not_indexed(): void
    {
        $network = LocalNetwork::factory()->create(['status' => LocalNetworkStatus::Forming]);

        $this->get(route('local-network.show', $network))
            ->assertOk()
            ->assertSee('noindex', false)
            ->assertSee('Quiero sumarme');
    }

    public function test_guest_joins_with_name_and_email_and_stays_pending_until_verified(): void
    {
        $network = $this->seedNetwork($this->lostCase());
        $referrer = LocalNetworkMember::factory()->create(['local_network_id' => $network->id]);

        $this->get($network->joinUrl($referrer))
            ->assertOk()
            ->assertSee('te invita');

        $this->post(route('local-network.join.store', $network), [
            'name' => 'Marta Gómez',
            'email' => 'marta@example.com',
            'ref' => $referrer->referral_code,
        ])->assertRedirect(route('local-network.show', $network));

        $user = User::query()->where('email', 'marta@example.com')->first();
        $member = $network->memberFor($user);

        $this->assertAuthenticatedAs($user);
        $this->assertSame(LocalNetworkMemberStatus::Pending, $member->status);
        $this->assertSame($referrer->id, $member->referred_by_member_id);

        event(new Verified($user));

        $this->assertSame(LocalNetworkMemberStatus::Active, $member->refresh()->status);
    }

    public function test_guest_with_an_existing_account_is_sent_to_login(): void
    {
        $network = $this->seedNetwork($this->lostCase());
        $existing = User::factory()->create();

        $this->post(route('local-network.join.store', $network), [
            'name' => 'Alguien',
            'email' => strtoupper($existing->email),
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull($network->memberFor($existing));
    }

    public function test_signed_in_user_joins_with_one_click_and_sees_the_first_mission(): void
    {
        $network = $this->seedNetwork($this->lostCase());
        $user = User::factory()->create();

        $this->actingAs($user)
            ->followingRedirects()
            ->post(route('local-network.join.store', $network))
            ->assertOk()
            ->assertSee('Tu primera misión')
            ->assertSee('Compartir por WhatsApp');

        $this->assertTrue($network->memberFor($user)->isActive());
    }

    public function test_pending_member_cannot_check_in(): void
    {
        $network = $this->seedNetwork($this->lostCase());
        $user = User::factory()->unverified()->create();
        LocalNetworkMember::factory()->pending()->create(['local_network_id' => $network->id, 'user_id' => $user->id]);
        $mission = $network->missions()->first();

        $this->actingAs($user)
            ->post(route('local-network.missions.checkin', $mission))
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(0, $mission->checkins()->count());
    }

    public function test_active_member_checks_in_once(): void
    {
        $network = $this->seedNetwork($this->lostCase());
        $member = LocalNetworkMember::factory()->create(['local_network_id' => $network->id]);
        $mission = $network->missions()->first();

        $this->actingAs($member->user)->post(route('local-network.missions.checkin', $mission))->assertRedirect();
        $this->actingAs($member->user)->post(route('local-network.missions.checkin', $mission))->assertRedirect();

        $this->assertSame(1, $mission->checkins()->count());
    }

    public function test_non_member_cannot_check_in(): void
    {
        $mission = LocalNetworkMission::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('local-network.missions.checkin', $mission))
            ->assertForbidden();
    }

    public function test_member_can_leave_and_come_back(): void
    {
        $network = $this->seedNetwork($this->lostCase());
        $member = LocalNetworkMember::factory()->create(['local_network_id' => $network->id]);

        $this->actingAs($member->user)->post(route('local-network.leave', $network))->assertRedirect();
        $this->assertNull($network->memberFor($member->user));

        $this->actingAs($member->user)->post(route('local-network.join.store', $network))->assertRedirect();
        $this->assertNotNull($network->memberFor($member->user));
    }

    public function test_opt_out_link_blocks_future_invites(): void
    {
        $user = User::factory()->create();
        $invite = LocalNetworkInvite::factory()->create(['user_id' => $user->id, 'email' => $user->email]);

        $this->get(route('local-network.invite.opt-out', $invite->token))->assertForbidden();

        $this->get($invite->optOutUrl())->assertOk()->assertSee('no te vamos a invitar más', false);

        $this->assertNotNull($user->refresh()->local_network_invites_opted_out_at);
        $this->assertFalse(app(InviteEligibility::class)->canInvite(LocalNetwork::factory()->create(), $user->email, $user->id));
    }

    public function test_invite_email_shows_the_case_mission_and_opt_out(): void
    {
        $case = $this->lostCase();
        $network = $this->seedNetwork($case);
        $invite = LocalNetworkInvite::factory()->create(['local_network_id' => $network->id]);

        $rendered = (new LocalNetworkInviteEmail($invite))->render();

        $this->assertStringContainsString($case->petable->reference(), $rendered);
        $this->assertStringContainsString('Así se ve una misión', $rendered);
        $this->assertStringContainsString('No me inviten más', $rendered);
    }

    public function test_invite_email_lists_every_case_ordered_by_number(): void
    {
        $first = $this->lostCase();
        $network = $this->seedNetwork($first);
        $second = $this->lostCase();
        $this->seedNetwork($second);
        $invite = LocalNetworkInvite::factory()->create(['local_network_id' => $network->id]);

        $rendered = (new LocalNetworkInviteEmail($invite))->render();

        $this->assertStringContainsString('Casos de la red:', $rendered);
        $this->assertLessThan(
            strpos($rendered, $second->petable->reference()),
            strpos($rendered, $first->petable->reference()),
        );
        $this->assertStringContainsString('caminatas solidarias de búsqueda conjunta', $rendered);
    }

    public function test_owner_profile_and_extras_link_to_the_network_page(): void
    {
        $owner = User::factory()->create();
        $case = $this->lostCase($owner);

        $this->actingAs($owner)
            ->get(route('pet.extras.show', $case->petable))
            ->assertOk()
            ->assertSee(route('pet.local-network.show', $case->petable), false);

        $this->assertTrue(Pet::query()->find($case->petable_id)->canSeedLocalNetwork());
    }
}
