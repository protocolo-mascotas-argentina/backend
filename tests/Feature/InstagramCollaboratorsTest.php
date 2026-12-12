<?php

namespace Tests\Feature;

use App\Enums\InstagramCollaboratorReason;
use App\Enums\InstagramCollaboratorStatus;
use App\Enums\InstagramPostStatus;
use App\Enums\NotificationType;
use App\Jobs\PublishInstagramPostJob;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Gathering;
use App\Models\InstagramPost;
use App\Models\InstagramPostCollaborator;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Instagram\InstagramCollaborators;
use App\Services\Instagram\InstagramPetPublishing;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(InstagramCollaborators::class)]
class InstagramCollaboratorsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Obelisco, Buenos Aires.
     */
    private const LAT = -34.6037;

    private const LNG = -58.3816;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        config([
            'media-library.disk_name' => 'public',
            'services.instagram_publishing.account_id' => '1784',
            'services.instagram_publishing.access_token' => 'token-abc',
            'services.instagram_publishing.graph_url' => 'https://graph.facebook.com',
            'services.instagram_publishing.graph_version' => 'v24.0',
        ]);
    }

    public function test_suggests_nearby_opted_in_verified_gatherings_only(): void
    {
        $post = $this->lostPost();
        $near = $this->gathering('cerca', 0.02);
        $this->gathering('lejos', 0.5);
        Gathering::factory()->instagramCollaborator('sin_verificar')->create(['is_verified' => false]);
        Gathering::factory()->instagramCollaborator('pausada')->create(['instagram_paused_at' => now()]);
        Gathering::factory()->instagramCollaborator('sin_optin')->create(['instagram_collab_opted_in_at' => null]);
        Gathering::factory()->instagramCollaborator('inactiva')->create(['is_active' => false]);

        $suggested = app(InstagramCollaborators::class)->suggest($post);

        $this->assertCount(1, $suggested);
        $this->assertTrue($suggested[0]->gathering->is($near));
        $this->assertSame(InstagramCollaboratorReason::Nearby, $suggested[0]->reason);
        $this->assertEqualsWithDelta(2.2, $suggested[0]->distanceKm, 0.3);
    }

    public function test_assigned_gatherings_qualify_from_anywhere_and_come_first(): void
    {
        $post = $this->lostPost();
        $near = $this->gathering('cerca', 0.01);
        $far = $this->gathering('asignada', 3.0);
        $post->gatherings()->attach($far->id, ['status' => 'active']);

        $suggested = app(InstagramCollaborators::class)->suggest($post);

        $this->assertSame([$far->id, $near->id], array_map(fn ($candidate): int => $candidate->gathering->id, $suggested));
        $this->assertSame(InstagramCollaboratorReason::Assigned, $suggested[0]->reason);
    }

    public function test_gatherings_assigned_to_a_found_case_qualify_from_anywhere(): void
    {
        $pet = Pet::factory()->create(['name' => '', 'species' => Species::DOG->value, 'gender' => 'M', 'description' => '']);
        $post = FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => Location::factory()->create(['lat' => self::LAT, 'lng' => self::LNG])->id,
            'status' => PostStatus::ACTIVE->value,
        ])->fresh();
        $far = $this->gathering('asignada', 3.0);
        $post->gatherings()->attach($far->id, ['status' => 'active']);

        $suggested = app(InstagramCollaborators::class)->suggest($post);

        $this->assertSame([$far->id], array_map(fn ($candidate): int => $candidate->gathering->id, $suggested));
        $this->assertSame(InstagramCollaboratorReason::Assigned, $suggested[0]->reason);
    }

    public function test_at_most_two_gatherings_closest_first(): void
    {
        $post = $this->lostPost();
        $third = $this->gathering('tercera', 0.05);
        $first = $this->gathering('primera', 0.01);
        $second = $this->gathering('segunda', 0.03);

        $suggested = app(InstagramCollaborators::class)->suggest($post);

        $this->assertSame([$first->id, $second->id], array_map(fn ($candidate): int => $candidate->gathering->id, $suggested));
        $this->assertNotContains($third->id, array_map(fn ($candidate): int => $candidate->gathering->id, $suggested));
    }

    public function test_at_the_same_distance_the_better_accept_rate_wins(): void
    {
        $post = $this->lostPost();
        $ignores = $this->gathering('ignora', 0.01);
        $accepts = $this->gathering('acepta', 0.01);
        InstagramPostCollaborator::factory()->for($ignores)->status(InstagramCollaboratorStatus::Pending)->create(['created_at' => now()->subDays(10)]);
        InstagramPostCollaborator::factory()->for($accepts)->status(InstagramCollaboratorStatus::Accepted)->create(['created_at' => now()->subDays(10)]);

        $suggested = app(InstagramCollaborators::class)->suggest($post);

        $this->assertTrue($suggested[0]->gathering->is($accepts));
        $this->assertSame(1.0, $suggested[0]->acceptRate);
        $this->assertSame(0.0, $suggested[1]->acceptRate);
    }

    public function test_the_familys_own_account_is_never_offered_as_a_gathering(): void
    {
        $post = $this->lostPost('grupo_familia');
        $this->gathering('grupo_familia', 0.01);

        $this->assertSame([], app(InstagramCollaborators::class)->suggest($post));
    }

    public function test_daily_cap_holds_back_nearby_cases_but_not_assigned_ones(): void
    {
        $post = $this->lostPost();
        $gathering = $this->gathering('cerca', 0.01);
        InstagramPostCollaborator::factory()->for($gathering)->create(['created_at' => now()->subHours(3)]);

        $collaborators = app(InstagramCollaborators::class);
        $this->assertSame([], $collaborators->suggest($post));
        $this->assertTrue($collaborators->candidates($post)[0]->capped);

        $post->gatherings()->attach($gathering->id, ['status' => 'active']);
        $this->assertCount(1, $collaborators->suggest($post));
    }

    public function test_weekly_cap_holds_back_even_assigned_cases(): void
    {
        $post = $this->lostPost();
        $gathering = $this->gathering('cerca', 0.01);
        $post->gatherings()->attach($gathering->id, ['status' => 'active']);
        InstagramPostCollaborator::factory()->count(4)->for($gathering)->create(['created_at' => now()->subDays(3)]);

        $this->assertSame([], app(InstagramCollaborators::class)->suggest($post));
    }

    public function test_queueing_records_the_chosen_gatherings(): void
    {
        Queue::fake();
        $post = $this->lostPostWithPhoto();
        $gathering = $this->gathering('cerca', 0.01);
        $outside = $this->gathering('lejos', 1.0);

        $record = app(InstagramPetPublishing::class)->queue($post, 'Texto', null, gatheringIds: [$gathering->id, $outside->id]);

        $rows = $record->collaborators()->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertSame(InstagramCollaboratorStatus::Planned, $rows[0]->status);
        $this->assertSame(InstagramCollaboratorReason::Nearby, $rows[0]->reason);
        $this->assertSame(InstagramCollaboratorReason::Staff, $rows[1]->reason);
        $this->assertSame('lejos', $rows[1]->username);
    }

    public function test_queueing_refuses_more_than_two_or_a_gathering_that_does_not_collaborate(): void
    {
        Queue::fake();
        $post = $this->lostPostWithPhoto();
        $ids = [$this->gathering('a', 0.01)->id, $this->gathering('b', 0.01)->id, $this->gathering('c', 0.01)->id];
        $publishing = app(InstagramPetPublishing::class);

        try {
            $publishing->queue($post, 'Texto', null, gatheringIds: $ids);
            $this->fail('Three gatherings should be refused.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('hasta 2 agrupaciones', $exception->getMessage());
        }

        $paused = Gathering::factory()->instagramCollaborator('pausada')->create(['instagram_paused_at' => now()]);

        $this->expectExceptionMessage('ya no colabora');
        $publishing->queue($post, 'Texto', null, gatheringIds: [$paused->id]);
    }

    public function test_publishing_invites_the_family_and_the_gatherings_and_tells_their_admins(): void
    {
        $this->fakeMeta();
        $post = $this->lostPostWithPhoto();
        $gathering = $this->gathering('grupo_cerca', 0.01);
        $admin = User::factory()->create();
        $gathering->users()->attach($admin->id, ['role' => 'admin']);
        $record = $this->planned($post, [$gathering], collaborator: 'familia');

        PublishInstagramPostJob::dispatchSync($record);

        $this->assertSame(InstagramPostStatus::Published, $record->fresh()->status);
        $row = InstagramPostCollaborator::query()->sole();
        $this->assertSame(InstagramCollaboratorStatus::Pending, $row->status);
        $this->assertNotNull($row->invited_at);
        Http::assertSent(fn (Request $request): bool => ($request['collaborators'] ?? null) === json_encode(['familia', 'grupo_cerca']));

        $notification = $admin->notifications()->sole();
        $this->assertSame(NotificationType::Gathering->value, $notification->data['type']);
        $this->assertSame('https://www.instagram.com/p/abc/', $notification->data['url']);
    }

    public function test_when_meta_refuses_the_gatherings_the_post_goes_out_without_them(): void
    {
        $this->fakeMeta(refuseGatherings: true);
        $post = $this->lostPostWithPhoto();
        $gathering = $this->gathering('no_existe', 0.01);
        $record = $this->planned($post, [$gathering], collaborator: 'familia');

        PublishInstagramPostJob::dispatchSync($record);

        $this->assertSame(InstagramPostStatus::Published, $record->fresh()->status);
        $row = InstagramPostCollaborator::query()->sole();
        $this->assertSame(InstagramCollaboratorStatus::Rejected, $row->status);
        $this->assertStringContainsString('Invalid collaborator', (string) $row->error);
        Http::assertSent(fn (Request $request): bool => ($request['collaborators'] ?? null) === json_encode(['familia']));
        $this->assertNull($gathering->fresh()->instagram_paused_at);

        InstagramPostCollaborator::factory()->for($gathering)->status(InstagramCollaboratorStatus::Planned, false)->create(['instagram_post_id' => $second = $this->planned($this->lostPostWithPhoto(), [], collaborator: 'familia')->id]);
        PublishInstagramPostJob::dispatchSync(InstagramPost::find($second));

        $this->assertSame(InstagramCollaborators::PAUSE_INVALID_ACCOUNT, $gathering->fresh()->instagram_pause_reason);
    }

    public function test_a_failed_post_cancels_the_invitations(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'boom']], 400)]);
        $post = $this->lostPostWithPhoto();
        $record = $this->planned($post, [$this->gathering('cerca', 0.01)]);

        PublishInstagramPostJob::dispatchSync($record);

        $this->assertSame(InstagramPostStatus::Failed, $record->fresh()->status);
        $this->assertSame(InstagramCollaboratorStatus::Cancelled, InstagramPostCollaborator::query()->sole()->status);
    }

    public function test_a_gathering_that_opted_out_before_the_post_went_out_is_left_out(): void
    {
        $this->fakeMeta();
        $post = $this->lostPostWithPhoto();
        $gathering = $this->gathering('se_fue', 0.01);
        $record = $this->planned($post, [$gathering]);
        $gathering->update(['instagram_collab_opted_in_at' => null]);

        PublishInstagramPostJob::dispatchSync($record);

        $this->assertSame(InstagramCollaboratorStatus::Cancelled, InstagramPostCollaborator::query()->sole()->status);
        Http::assertNotSent(fn (Request $request): bool => isset($request['collaborators']));
    }

    public function test_answers_are_read_after_six_hours_and_closed_at_forty_eight(): void
    {
        $record = InstagramPost::factory()->create(['media_id' => '555']);
        $accepts = InstagramPostCollaborator::factory()->for($record)->create(['username' => 'Acepta', 'invited_at' => now()->subHours(7)]);
        $waits = InstagramPostCollaborator::factory()->for($record)->create(['username' => 'espera', 'invited_at' => now()->subHours(7)]);
        $tooSoon = InstagramPostCollaborator::factory()->create(['invited_at' => now()->subHours(2)]);
        Http::fake(['graph.facebook.com/v24.0/555/collaborators*' => Http::response(['data' => [
            ['id' => '1', 'username' => 'acepta', 'invite_status' => 'Accepted'],
            ['id' => '2', 'username' => 'espera', 'invite_status' => 'Pending'],
        ]])]);

        $this->artisan('app:instagram-check-collaborators')->assertSuccessful();

        $this->assertSame(InstagramCollaboratorStatus::Accepted, $accepts->fresh()->status);
        $this->assertNotNull($accepts->fresh()->final_at);
        $this->assertSame(InstagramCollaboratorStatus::Pending, $waits->fresh()->status);
        $this->assertNull($waits->fresh()->final_at);
        $this->assertNotNull($waits->fresh()->checked_at);
        $this->assertNull($tooSoon->fresh()->checked_at);

        $this->travel(42)->hours();
        $this->artisan('app:instagram-check-collaborators')->assertSuccessful();

        $this->assertSame(InstagramCollaboratorStatus::Pending, $waits->fresh()->status);
        $this->assertNotNull($waits->fresh()->final_at);
    }

    public function test_five_unaccepted_invitations_in_a_row_pause_the_gathering_and_tell_its_admins(): void
    {
        $gathering = $this->gathering('silenciosa', 0.01);
        $admin = User::factory()->create();
        $gathering->users()->attach($admin->id, ['role' => 'admin']);
        InstagramPostCollaborator::factory()->for($gathering)->status(InstagramCollaboratorStatus::Accepted)->create(['final_at' => now()->subDays(20)]);
        InstagramPostCollaborator::factory()->count(4)->for($gathering)->status(InstagramCollaboratorStatus::Declined)->create(['final_at' => now()->subDays(5)]);
        $record = InstagramPost::factory()->create(['media_id' => '777']);
        InstagramPostCollaborator::factory()->for($record)->for($gathering)->create(['username' => 'silenciosa', 'invited_at' => now()->subHours(49), 'checked_at' => now()->subHours(40)]);
        Http::fake(['graph.facebook.com/v24.0/777/collaborators*' => Http::response(['data' => []])]);

        $this->artisan('app:instagram-check-collaborators')->assertSuccessful();

        $gathering->refresh();
        $this->assertNotNull($gathering->instagram_paused_at);
        $this->assertSame(InstagramCollaborators::PAUSE_UNACCEPTED, $gathering->instagram_pause_reason);
        $this->assertStringContainsString('Pausamos', $admin->notifications()->sole()->data['title']);
        $this->assertSame([], app(InstagramCollaborators::class)->suggest($this->lostPost()));
    }

    public function test_admin_preview_fills_in_the_suggested_gatherings(): void
    {
        $post = $this->lostPostWithPhoto();
        $near = $this->gathering('cerca', 0.01);
        $far = $this->gathering('lejos', 1.0);

        $this->actingAs($this->staff())
            ->get(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))
            ->assertOk()
            ->assertSee('Agrupaciones colaboradoras')
            ->assertViewHas('gatheringPicker', fn (array $picker): bool => $picker['selected'] === [$near->id]
                && in_array($far->id, array_column($picker['options'], 'id'), true));
    }

    public function test_admin_confirm_sends_the_kept_gatherings(): void
    {
        Queue::fake();
        $post = $this->lostPostWithPhoto();
        $gathering = $this->gathering('cerca', 0.01);

        $this->actingAs($this->staff())
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => 'Texto', 'gatherings' => [$gathering->id]])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.instagram.index'));

        $this->assertSame($gathering->id, InstagramPostCollaborator::query()->sole()->gathering_id);
    }

    public function test_gathering_admin_opts_in_with_account_point_and_radius(): void
    {
        Http::fake(['graph.facebook.com/v24.0/1784*' => Http::response(['business_discovery' => ['username' => 'grupo.zona']])]);
        $gathering = Gathering::factory()->verified()->create();
        $admin = User::factory()->create();
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('gatherings.instagram.edit', $gathering))
            ->assertOk()
            ->assertSee('Invítennos como colaboradores');

        $this->actingAs($admin)
            ->put(route('gatherings.instagram.update', $gathering), ['enabled' => '1', 'instagram_handle' => '@grupo.zona', 'center_lat' => self::LAT, 'center_lng' => self::LNG, 'radius_km' => 25])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('gatherings.instagram.edit', $gathering));

        $gathering->refresh();
        $this->assertSame('grupo.zona', $gathering->instagram_handle);
        $this->assertNotNull($gathering->instagram_collab_opted_in_at);
        $this->assertSame($admin->id, $gathering->instagram_collab_opted_in_by);
        $this->assertSame(25, $gathering->instagram_radius_km);
        $this->assertTrue($gathering->instagram_handle_found);
        $this->assertTrue($gathering->collaboratesOnInstagram());

        $this->actingAs($admin)
            ->put(route('gatherings.instagram.update', $gathering), ['enabled' => '0', 'instagram_handle' => 'grupo.zona'])
            ->assertSessionHasNoErrors();

        $this->assertNull($gathering->fresh()->instagram_collab_opted_in_at);
    }

    public function test_opting_in_needs_the_account_the_point_and_a_listed_radius(): void
    {
        $gathering = Gathering::factory()->verified()->create();
        $admin = User::factory()->create();
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $this->actingAs($admin)
            ->put(route('gatherings.instagram.update', $gathering), ['enabled' => '1', 'radius_km' => 7])
            ->assertSessionHasErrors(['instagram_handle', 'center_lat', 'radius_km']);

        $this->assertNull($gathering->fresh()->instagram_collab_opted_in_at);
    }

    public function test_an_unconfirmed_account_is_saved_with_a_warning(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'not found']], 400)]);
        $gathering = Gathering::factory()->verified()->create();

        $this->actingAs($this->staff())
            ->put(route('gatherings.instagram.update', $gathering), ['enabled' => '1', 'instagram_handle' => 'personal', 'center_lat' => self::LAT, 'center_lng' => self::LNG, 'radius_km' => 10])
            ->assertSessionHasNoErrors();

        $this->assertFalse($gathering->fresh()->instagram_handle_found);

        $this->actingAs($this->staff())
            ->get(route('gatherings.instagram.edit', $gathering))
            ->assertSee('No pudimos confirmar la cuenta');
    }

    public function test_only_gathering_admins_and_staff_reach_the_page(): void
    {
        $gathering = Gathering::factory()->verified()->create();
        $member = User::factory()->create();
        $gathering->users()->attach($member->id, ['role' => 'member']);

        $this->actingAs($member)->get(route('gatherings.instagram.edit', $gathering))->assertForbidden();
        $this->actingAs($member)->put(route('gatherings.instagram.update', $gathering), [])->assertForbidden();
        $this->actingAs($this->staff())->get(route('gatherings.instagram.edit', $gathering))->assertOk();
    }

    public function test_admins_switch_invitations_back_on_after_a_pause(): void
    {
        $gathering = $this->gathering('pausada', 0.01);
        $gathering->update(['instagram_paused_at' => now(), 'instagram_pause_reason' => InstagramCollaborators::PAUSE_UNACCEPTED]);
        $admin = User::factory()->create();
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('gatherings.instagram.edit', $gathering))
            ->assertSee('Reactivar las invitaciones');

        $this->actingAs($admin)
            ->post(route('gatherings.instagram.resume', $gathering))
            ->assertRedirect(route('gatherings.instagram.edit', $gathering));

        $this->assertNull($gathering->fresh()->instagram_paused_at);
    }

    public function test_public_pages_show_the_mark_after_the_first_accepted_collab_and_hide_the_area(): void
    {
        $gathering = $this->gathering('difunde', 0.01);

        $this->get(route('gatherings.show', $gathering))->assertOk()->assertDontSee('Difunde en el Instagram');

        InstagramPostCollaborator::factory()->for($gathering)->status(InstagramCollaboratorStatus::Accepted)->create();
        InstagramPostCollaborator::factory()->for($gathering)->status(InstagramCollaboratorStatus::Declined)->create();

        $this->get(route('gatherings.show', $gathering))->assertOk()->assertSee('Difunde en el Instagram')->assertSee('1 caso compartido');
        $this->get(route('gatherings.index'))->assertOk()->assertSee('Difunde en el Instagram');

        $json = $this->getJson(route('gatherings.index'))->assertOk()->json('data.0');
        $this->assertArrayNotHasKey('instagram_center_lat', $json);
        $this->assertArrayNotHasKey('instagram_radius_km', $json);
    }

    /**
     * @param  list<Gathering>  $gatherings
     */
    private function planned(LostPet $post, array $gatherings, ?string $collaborator = null): InstagramPost
    {
        $record = InstagramPost::factory()->pending()->create(['pet_id' => $post->petable->id, 'caption' => 'Texto', 'collaborator' => $collaborator]);

        foreach ($gatherings as $gathering) {
            InstagramPostCollaborator::factory()->for($record)->for($gathering)->status(InstagramCollaboratorStatus::Planned, false)->create([
                'username' => $gathering->instagram_handle,
                'invited_at' => null,
            ]);
        }

        return $record;
    }

    private function fakeMeta(bool $refuseGatherings = false): void
    {
        Http::fake(function (Request $request) use ($refuseGatherings) {
            $url = $request->url();

            if (str_contains($url, '/1784/media_publish')) {
                return Http::response(['id' => 'media-99']);
            }

            if (str_contains($url, '/1784/media')) {
                $collaborators = json_decode((string) ($request['collaborators'] ?? '[]'), true);

                return $refuseGatherings && count($collaborators) > 1
                    ? Http::response(['error' => ['message' => 'Invalid collaborator']], 400)
                    : Http::response(['id' => 'container-7']);
            }

            if (str_contains($url, '/container-7')) {
                return Http::response(['status_code' => 'FINISHED']);
            }

            return Http::response(['permalink' => 'https://www.instagram.com/p/abc/']);
        });
    }

    /**
     * A gathering opted in around a point north of the Obelisco, $offset
     * degrees of latitude away (0.01° ≈ 1.1 km), with a 10 km radius.
     */
    private function gathering(string $handle, float $offset): Gathering
    {
        return Gathering::factory()->instagramCollaborator($handle, self::LAT + $offset, self::LNG, 10)->create();
    }

    private function lostPost(?string $instagram = null): LostPet
    {
        $pet = Pet::factory()->create(['name' => 'Toby', 'species' => Species::DOG->value, 'gender' => 'M', 'description' => '']);

        return LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => Contact::factory()->create(['instagram' => $instagram])->id,
            'location_id' => Location::factory()->create(['lat' => self::LAT, 'lng' => self::LNG])->id,
            'status' => PostStatus::ACTIVE->value,
        ])->fresh();
    }

    private function lostPostWithPhoto(): LostPet
    {
        $post = $this->lostPost();

        $image = imagecreatetruecolor(400, 300);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 120, 40));
        ob_start();
        imagejpeg($image, null, 85);
        $jpeg = (string) ob_get_clean();

        $post->petable->addMediaFromString($jpeg)->usingFileName('photo-'.uniqid().'.jpg')->toMediaCollection('photos');

        return $post->fresh();
    }

    private function staff(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        return $user;
    }
}
