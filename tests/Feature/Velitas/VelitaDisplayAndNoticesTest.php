<?php

namespace Tests\Feature\Velitas;

use App\Console\Commands\AnnounceVelitas;
use App\Http\Controllers\Admin\VelitaSettingsController;
use App\Mail\VelitasLaunchNotice;
use App\Mail\VelitasWentOut;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPostMember;
use App\Models\PostVelita;
use App\Models\User;
use App\Services\Feed\PetWallFeed;
use App\Services\Velitas\NotifyDarkCases;
use App\Settings\VelitaSettings;
use App\Utils\Enums\PostStatus;
use App\View\Components\Velitas\Card;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(NotifyDarkCases::class)]
#[CoversClass(Card::class)]
#[CoversClass(AnnounceVelitas::class)]
#[CoversClass(VelitaSettingsController::class)]
class VelitaDisplayAndNoticesTest extends TestCase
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

    private function lostPost(array $attributes = [], bool $paidEmails = false): LostPet
    {
        $factory = LostPet::factory();

        if ($paidEmails) {
            $factory = $factory;
        }

        return $factory->create(array_merge([
            'pet_name' => 'Toby',
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
        ], $attributes));
    }

    private function coManager(LostPet|FoundPet $post): User
    {
        return PetPostMember::factory()->create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->id,
        ])->user;
    }

    private function velitaTitles(User $user): array
    {
        return $user->notifications()->get()->pluck('data.title')->all();
    }

    public function test_the_family_hears_once_when_the_last_velita_burns_out(): void
    {
        Mail::fake();
        $post = $this->lostPost([], paidEmails: true);
        $member = $this->coManager($post);
        PostVelita::factory()->litFor($post)->burntOut()->create();

        $this->assertSame(1, app(NotifyDarkCases::class)->handle());

        $this->assertContains('Se apagaron las velitas de Toby', $this->velitaTitles($post->user));
        $this->assertContains('Se apagaron las velitas de Toby', $this->velitaTitles($member));
        Mail::assertQueued(VelitasWentOut::class, fn (VelitasWentOut $mail): bool => $mail->hasTo($post->user->email));
        Mail::assertQueuedCount(1);

        $this->assertSame(0, app(NotifyDarkCases::class)->handle());
        $this->assertCount(1, $this->velitaTitles($post->user));
    }

    public function test_lost_posts_email_their_holder_and_found_posts_never_do(): void
    {
        Mail::fake();
        $lost = $this->lostPost();
        $found = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        PostVelita::factory()->litFor($lost)->burntOut()->create();
        PostVelita::factory()->litFor($found)->burntOut()->create();

        $this->assertSame(2, app(NotifyDarkCases::class)->handle());

        Mail::assertQueued(VelitasWentOut::class, 1);
        Mail::assertQueued(VelitasWentOut::class, fn (VelitasWentOut $mail): bool => $mail->hasTo($lost->user->email));
        $this->assertCount(1, $this->velitaTitles($found->user));
    }

    public function test_a_velita_burning_out_while_another_is_lit_says_nothing(): void
    {
        $post = $this->lostPost();
        $member = $this->coManager($post);
        PostVelita::factory()->litFor($post)->burntOut()->create();
        PostVelita::factory()->litFor($post, $member)->create();

        $this->assertSame(0, app(NotifyDarkCases::class)->handle());

        $this->assertSame([], $this->velitaTitles($post->user));
        $this->assertSame(0, PostVelita::query()->whereNull('dark_notified_at')->where('burns_out_at', '<=', now())->count());
    }

    public function test_closed_cases_go_dark_in_silence(): void
    {
        $post = $this->lostPost(['status' => PostStatus::REUNITED->value]);
        PostVelita::factory()->litFor($post)->burntOut()->create();

        $this->assertSame(0, app(NotifyDarkCases::class)->handle());
        $this->assertSame([], $this->velitaTitles($post->user));
    }

    public function test_strangers_see_the_lit_velitas_but_no_button(): void
    {
        $post = $this->lostPost();
        PostVelita::factory()->litFor($post)->create(['lit_at' => now()->subHours(3)]);
        PostVelita::factory()->litFor($post, $this->coManager($post))->create();

        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $post, 'viewer' => User::factory()->create()])
            ->assertSee('2 velitas encendidas')
            ->assertSee('2 en total')
            ->assertSee('La familia sigue buscando.')
            ->assertDontSee('Sumar una velita');
    }

    public function test_the_family_sees_the_button_and_strangers_nothing_without_velitas(): void
    {
        $post = $this->lostPost();

        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $post, 'viewer' => $post->user])
            ->assertSee('Encender una velita')
            ->assertSee('encuentre el camino a casa');

        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $post, 'viewer' => null])
            ->assertDontSee('Velitas');
    }

    public function test_a_lone_velita_hides_the_total(): void
    {
        $post = $this->lostPost();
        PostVelita::factory()->litFor($post)->create();

        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $post, 'viewer' => null])
            ->assertSee('1 velita encendida')
            ->assertDontSee('en total');
    }

    public function test_reunited_cases_keep_only_a_quiet_total(): void
    {
        $post = $this->lostPost(['status' => PostStatus::REUNITED->value]);
        PostVelita::factory()->litFor($post)->count(3)->burntOut()->create();

        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $post, 'viewer' => null])
            ->assertSee('3 velitas encendidas durante la búsqueda.')
            ->assertDontSee('mm-velita__flame', false);
    }

    public function test_deceased_cases_show_nothing(): void
    {
        $post = $this->lostPost(['status' => PostStatus::DECEASED->value]);
        PostVelita::factory()->litFor($post)->create();

        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $post, 'viewer' => $post->user])
            ->assertDontSee('velita');
    }

    public function test_the_wall_flags_tiles_with_lit_velitas_in_one_go(): void
    {
        $post = $this->lostPost(['bumped_at' => now()->addMinute()]);
        PostVelita::factory()->litFor($post)->count(2)->create();

        [$posts] = app(PetWallFeed::class)->chunk(null);
        $tile = $posts->first(fn ($candidate) => $candidate instanceof LostPet && $candidate->is($post));

        $this->assertNotNull($tile);
        $this->assertSame(2, $tile->getAttribute('_velitas'));

        $this->blade('<x-pet-wall-tile :post="$post" />', ['post' => $tile])
            ->assertSee('2 velitas encendidas')
            ->assertSee('mm-velita__flame', false);
    }

    public function test_the_case_page_carries_the_card(): void
    {
        $post = $this->lostPost();

        $this->actingAs($post->user)
            ->get(route('pet.profile', $post->petable_id))
            ->assertOk()
            ->assertSee('id="velitas"', false)
            ->assertSee('Encender una velita');
    }

    public function test_the_dashboard_offers_the_button(): void
    {
        $post = $this->lostPost();

        $this->actingAs($post->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('pet.velitas.store', $post->petable_id));
    }

    public function test_staff_switch_velitas_off(): void
    {
        $admin = User::factory()->create();
        Permission::findOrCreate('system');
        $admin->givePermissionTo('system');

        $this->actingAs(User::factory()->create())->get(route('admin.velitas.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.velitas.index'))->assertOk()->assertSee('Encendidas ahora');

        $this->actingAs($admin)
            ->put(route('admin.velitas.update'), ['enabled' => '0', 'burn_hours' => 36, 'cooldown_hours' => 12, 'bump_hours' => 24])
            ->assertRedirect(route('admin.velitas.index'));

        $settings = app(VelitaSettings::class)->refresh();
        $this->assertFalse($settings->enabled);
        $this->assertSame(36, $settings->burnHours);
    }

    public function test_the_launch_announcement_reaches_each_family_member_once(): void
    {
        Mail::fake();
        $post = $this->lostPost([], paidEmails: true);
        $member = $this->coManager($post);
        $this->lostPost(['status' => PostStatus::REUNITED->value]);

        $this->artisan('app:announce-velitas')->assertSuccessful();
        $this->artisan('app:announce-velitas')->assertSuccessful();

        $this->assertSame(['Ya podés encender una velita por Toby'], $this->velitaTitles($post->user));
        $this->assertSame(['Ya podés encender una velita por Toby'], $this->velitaTitles($member));
        Mail::assertQueuedCount(1);
        Mail::assertQueued(VelitasLaunchNotice::class);
    }

    public function test_the_announcement_refuses_while_velitas_are_off(): void
    {
        app(VelitaSettings::class)->fill(['enabled' => false])->save();

        $this->artisan('app:announce-velitas')->assertFailed();
    }
}
