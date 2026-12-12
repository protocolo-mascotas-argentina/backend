<?php

namespace Tests\Feature;

use App\Http\Controllers\OutboundLinkController;
use App\Models\Link;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(OutboundLinkController::class)]
class OutboundLinkControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::findOrCreate('add links');
    }

    private function linkOn(LostPet $lostPet, array $attributes = []): Link
    {
        return Link::factory()->create(array_merge([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
        ], $attributes));
    }

    public function test_the_interstitial_names_the_real_destination_before_leaving(): void
    {
        $lostPet = LostPet::factory()->create();
        $link = $this->linkOn($lostPet, ['url' => 'https://www.facebook.com/groups/123']);

        $this->get(route('links.out', $link))
            ->assertOk()
            ->assertSee('facebook.com')
            ->assertSee('Estás saliendo de Misión Mascota')
            ->assertSee('https://www.facebook.com/groups/123');
    }

    public function test_visiting_the_gateway_counts_a_click(): void
    {
        $link = $this->linkOn(LostPet::factory()->create());

        $this->get(route('links.out', $link))->assertOk();
        $this->get(route('links.out', $link))->assertOk();

        $this->assertSame(2, $link->fresh()->clicks);
        $this->assertNotNull($link->fresh()->last_clicked_at);
    }

    public function test_unverified_links_are_hidden_from_the_public(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $lostPet = LostPet::factory()->create(['user_id' => $owner->id]);
        $link = $this->linkOn($lostPet, [
            'status' => LinkStatus::UNVERIFIED,
            'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
        ]);

        $this->get(route('links.out', $link))->assertNotFound();

        $stranger = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($stranger)->get(route('links.out', $link))->assertNotFound();

        $this->actingAs($owner)->get(route('links.out', $link))
            ->assertOk()
            ->assertSee('todavía no fue verificado');
    }

    public function test_rejected_links_are_hidden_from_the_public_but_staff_can_inspect_them(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $lostPet = LostPet::factory()->create(['user_id' => $owner->id]);
        $link = $this->linkOn($lostPet, [
            'status' => LinkStatus::UNSAFE,
            'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
            'url' => 'https://bit.ly/abc',
        ]);

        $this->get(route('links.out', $link))->assertNotFound();

        $staff = User::factory()->create(['email_verified_at' => now()]);
        $staff->givePermissionTo('add links');

        $this->actingAs($staff)->get(route('links.out', $link))->assertOk();
    }

    public function test_a_deleted_link_is_gone(): void
    {
        $link = $this->linkOn(LostPet::factory()->create());
        $link->delete();

        $this->get(route('links.out', $link))->assertNotFound();
    }
}
