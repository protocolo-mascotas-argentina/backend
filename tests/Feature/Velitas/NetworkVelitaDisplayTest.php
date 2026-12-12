<?php

namespace Tests\Feature\Velitas;

use App\Models\AppCarryReceipt;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Feed\PetWallFeed;
use App\Services\Velitas\VelitaSummary;
use App\Settings\VelitaSettings;
use App\Utils\Enums\PostStatus;
use App\View\Components\PetWallTile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * Network velitas (mm-mobile docs/spread.md) show apart from the family's:
 * strangers see how many phones passed the case on lately, the family how far
 * it went in all, a reunited case keeps the total, and the wall tile a chip.
 */
#[CoversClass(VelitaSummary::class)]
#[CoversClass(PetWallTile::class)]
class NetworkVelitaDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(VelitaSettings::class)->fill([
            'enabled' => true, 'burnHours' => 48, 'cooldownHours' => 24, 'bumpHours' => 24,
            'networkEnabled' => true, 'networkThreshold' => 5, 'networkBumpHours' => 24, 'networkBurnHours' => 168,
        ])->save();
    }

    public function test_strangers_see_the_burning_network_velitas_apart_from_the_family(): void
    {
        $post = $this->lostPost();
        $this->carriers($post, 3);
        $this->carriers($post, 2, burnt: true);

        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $post, 'viewer' => User::factory()->create()])
            ->assertSee('Velitas de la red: 3 teléfonos lo pasaron de mano en mano estos días.')
            ->assertDontSee('Tu caso llegó')
            ->assertDontSee('La familia sigue buscando.'); // no family velita lit
    }

    public function test_the_family_sees_how_far_the_case_went(): void
    {
        $post = $this->lostPost();
        $this->carriers($post, 1);
        $this->carriers($post, 4, burnt: true);

        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $post, 'viewer' => $post->user])
            ->assertSee('Tu caso llegó en persona a 5 teléfonos.')
            ->assertSee('cada teléfono nuevo lo sube en el muro');

        // Only burnt-out ones: strangers see nothing, the family still the total.
        $quiet = $this->lostPost();
        $this->carriers($quiet, 2, burnt: true);
        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $quiet, 'viewer' => null])->assertDontSee('teléfono');
        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $quiet, 'viewer' => $quiet->user])->assertSee('Tu caso llegó en persona a 2 teléfonos.');
    }

    public function test_a_reunited_case_keeps_the_total_and_switched_off_shows_nothing(): void
    {
        $post = $this->lostPost(['status' => PostStatus::REUNITED->value]);
        $this->carriers($post, 4, burnt: true);

        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $post, 'viewer' => null])
            ->assertSee('Pasó en persona por 4 teléfonos durante la búsqueda.')
            ->assertDontSee('velitas encendidas durante');

        app(VelitaSettings::class)->fill(['networkEnabled' => false])->save();
        $this->blade('<x-velitas.card :post="$post" :viewer="$viewer" />', ['post' => $post, 'viewer' => null])->assertDontSee('teléfono');
    }

    public function test_the_wall_tile_shows_a_chip_for_phones_carrying_it(): void
    {
        $post = $this->lostPost(['bumped_at' => now()->addMinute()]);
        $this->carriers($post, 3);

        [$posts] = app(PetWallFeed::class)->chunk(null);
        $tile = $posts->first(fn ($candidate) => $candidate instanceof LostPet && $candidate->is($post));

        $this->assertSame(3, $tile->getAttribute('_network'));
        $this->assertSame(0, $tile->getAttribute('_velitas'));
        $this->blade('<x-pet-wall-tile :post="$post" />', ['post' => $tile])
            ->assertSee('pasó por 3 teléfonos')
            ->assertDontSee('mm-velita__flame', false);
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

    private function carriers(LostPet $post, int $n, bool $burnt = false): void
    {
        for ($i = 0; $i < $n; $i++) {
            AppCarryReceipt::query()->create([
                'case_id' => 'mm:'.$post->petable_id,
                'pet_id' => $post->petable_id,
                'post_type' => $post->getMorphClass(),
                'post_id' => $post->id,
                'giver_key' => Str::random(43),
                'receiver_key' => Str::random(43),
                'week' => '2026-W50',
                'tuple' => 'x',
                'giver_signature' => 'x',
                'receiver_signature' => 'x',
                'lit_at' => $burnt ? now()->subDays(10) : now()->subHour(),
                'burns_out_at' => $burnt ? now()->subDays(3) : now()->addDays(6),
            ]);
        }
    }
}
