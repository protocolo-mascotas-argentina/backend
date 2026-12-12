<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\LocalNetworkController;
use App\Http\Controllers\LocalNetworkInviteController;
use App\Mail\LocalNetworkInviteEmail;
use App\Models\LocalNetwork;
use App\Models\LocalNetworkInvite;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\LocalNetworkInviteStatus;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(LocalNetworkController::class)]
#[CoversClass(LocalNetworkInviteController::class)]
class LocalNetworkTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('manage local networks');
        $user->givePermissionTo('manage local networks');

        return $user;
    }

    public function test_admin_can_create_a_local_network(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.local-networks.store'), [
            'name' => 'Red Local Palermo',
            'description' => 'Colaboración vecinal',
            'area_label' => 'Palermo',
            'center_lat' => -34.58,
            'center_lng' => -58.42,
            'radius_km' => 5,
        ]);

        $network = LocalNetwork::query()->where('name', 'Red Local Palermo')->first();

        $this->assertNotNull($network);
        $this->assertSame($admin->id, $network->created_by);
        $response->assertRedirect(route('admin.local-networks.show', $network));
    }

    public function test_create_page_renders_with_the_explainer(): void
    {
        config()->set('services.google.apikey-js', 'test-google-maps-key');

        $this->actingAs($this->admin())
            ->get(route('admin.local-networks.create'))
            ->assertOk()
            ->assertSee('Para qué sirve', false)
            ->assertSee('Cómo funciona', false)
            ->assertSee('Hacé click en el mapa para elegir la latitud y longitud', false)
            ->assertSee('local-network-create-map', false);
    }

    public function test_user_without_permission_cannot_manage_networks(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.local-networks.index'))
            ->assertForbidden();
    }

    public function test_candidates_endpoint_returns_nearby_post_owners(): void
    {
        $admin = $this->admin();

        $owner = User::factory()->create();
        $location = Location::factory()->create(['lat' => -34.58, 'lng' => -58.42]);
        LostPet::factory()->create([
            'user_id' => $owner->id,
            'location_id' => $location->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $response = $this->actingAs($admin)->getJson(route('admin.local-networks.candidates', [
            'lat' => -34.58,
            'lng' => -58.42,
            'radius_km' => 10,
        ]));

        $response->assertOk();
        $this->assertContains($owner->id, collect($response->json('candidates'))->pluck('user_id')->all());
    }

    public function test_sending_invites_creates_records_and_sends_mail(): void
    {
        Mail::fake();

        $admin = $this->admin();
        $network = LocalNetwork::factory()->create(['created_by' => $admin->id]);
        $existingUser = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.local-networks.invites.store', $network), [
            'user_ids' => [$existingUser->id],
            'emails' => ['nuevo@ejemplo.com'],
        ])->assertRedirect();

        $this->assertDatabaseHas('local_network_invites', [
            'local_network_id' => $network->id,
            'email' => $existingUser->email,
        ]);
        $this->assertDatabaseHas('local_network_invites', [
            'local_network_id' => $network->id,
            'email' => 'nuevo@ejemplo.com',
        ]);

        Mail::assertSent(LocalNetworkInviteEmail::class, 2);
    }

    public function test_invite_email_renders_with_network_details(): void
    {
        $network = LocalNetwork::factory()->create([
            'name' => 'Red Local Chacarita',
            'area_label' => 'Chacarita',
            'description' => 'Coordinamos rastrillajes en la zona.',
        ]);
        $invite = LocalNetworkInvite::factory()->create(['local_network_id' => $network->id]);

        $rendered = (new LocalNetworkInviteEmail($invite))->render();

        $this->assertStringContainsString('Red Local Chacarita', $rendered);
        $this->assertStringContainsString('Chacarita', $rendered);
        $this->assertStringContainsString('Coordinamos rastrillajes en la zona.', $rendered);
        $this->assertStringContainsString('Me interesa conocer la propuesta', $rendered);
        $this->assertStringContainsString($invite->token, $rendered);
        $this->assertStringContainsString('signature=', $rendered);
    }

    public function test_sending_invites_requires_at_least_one_recipient(): void
    {
        $admin = $this->admin();
        $network = LocalNetwork::factory()->create(['created_by' => $admin->id]);

        $this->actingAs($admin)->post(route('admin.local-networks.invites.store', $network), [])
            ->assertSessionHasErrors('recipients');
    }

    public function test_public_consent_page_is_visible_to_guests_with_signed_url(): void
    {
        $invite = LocalNetworkInvite::factory()->create();

        $this->get($invite->signedUrl())
            ->assertOk()
            ->assertSee($invite->localNetwork->name)
            ->assertSee('Tu privacidad y tu consentimiento', false);
    }

    public function test_consent_page_rejects_unsigned_url(): void
    {
        $invite = LocalNetworkInvite::factory()->create();

        $this->get(route('local-network.invite.show', $invite->token))
            ->assertForbidden();
    }

    public function test_authenticated_user_can_accept_invite_and_becomes_member(): void
    {
        $user = User::factory()->create();
        $invite = LocalNetworkInvite::factory()->create();

        $this->actingAs($user)
            ->post(route('local-network.invite.accept', $invite->token))
            ->assertRedirect();

        $this->assertDatabaseHas('local_network_members', [
            'local_network_id' => $invite->local_network_id,
            'user_id' => $user->id,
        ]);
        $this->assertSame(
            LocalNetworkInviteStatus::Accepted,
            $invite->refresh()->status,
        );
    }

    public function test_guest_cannot_accept_invite(): void
    {
        $invite = LocalNetworkInvite::factory()->create();

        $this->post(route('local-network.invite.accept', $invite->token))
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('local_network_members', [
            'local_network_id' => $invite->local_network_id,
        ]);
    }

    public function test_invite_can_be_declined(): void
    {
        $invite = LocalNetworkInvite::factory()->create();

        $this->post(route('local-network.invite.decline', $invite->token))
            ->assertRedirect();

        $this->assertSame(
            LocalNetworkInviteStatus::Declined,
            $invite->refresh()->status,
        );
    }
}
