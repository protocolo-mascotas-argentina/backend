<?php

namespace Tests\Feature\Exchange;

use App\Enums\ExchangePartnerStatus;
use App\Http\Controllers\Admin\ExchangePartnersController;
use App\Http\Controllers\DeveloperKeysController;
use App\Http\Requests\Admin\ApproveExchangePartnerRequest;
use App\Http\Requests\StoreExchangePartnerRequest;
use App\Models\ExchangePartner;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(DeveloperKeysController::class)]
#[CoversClass(StoreExchangePartnerRequest::class)]
#[CoversClass(ExchangePartnersController::class)]
#[CoversClass(ApproveExchangePartnerRequest::class)]
#[CoversClass(ExchangePartner::class)]
class ExchangePartnersTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['biz.exchange.enabled' => true]);
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get(route('developers.keys.index'))->assertRedirect(route('login'));
    }

    public function test_a_platform_asks_for_access(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('developers.keys.index'))
            ->assertOk()
            ->assertSee('Pedir acceso')
            ->assertSee('noindex', false);

        $this->actingAs($user)
            ->post(route('developers.keys.store'), [
                'name' => 'Otra Plataforma',
                'publisher' => ' OtraPlataforma.org ',
                'contact_email' => 'dev@otraplataforma.org',
                'purpose' => 'Cruzar nuestros casos de perros perdidos en Córdoba con los suyos.',
                'terms' => '1',
            ])
            ->assertRedirect(route('developers.keys.index'))
            ->assertSessionHas('success');

        $partner = ExchangePartner::query()->where('publisher', 'otraplataforma.org')->sole();

        $this->assertSame(ExchangePartnerStatus::Pending, $partner->status);
        $this->assertSame($user->id, $partner->user_id);
        $this->assertNotNull($partner->terms_accepted_at);

        $this->actingAs($user)
            ->get(route('developers.keys.index'))
            ->assertSee('Estamos revisando el pedido.')
            ->assertDontSee('Pedir acceso');
    }

    public function test_the_request_needs_a_domain_a_purpose_and_the_obligations(): void
    {
        ExchangePartner::factory()->create(['publisher' => 'tomada.org']);

        $this->actingAs(User::factory()->create())
            ->post(route('developers.keys.store'), [
                'name' => 'X',
                'publisher' => 'https://tomada.org/',
                'contact_email' => 'no-es-correo',
                'purpose' => 'corto',
            ])
            ->assertSessionHasErrors(['publisher', 'contact_email', 'purpose', 'terms']);

        $this->actingAs(User::factory()->create())
            ->post(route('developers.keys.store'), ['name' => 'X', 'publisher' => 'tomada.org', 'contact_email' => 'a@b.org', 'purpose' => str_repeat('a', 40), 'terms' => '1'])
            ->assertSessionHasErrors(['publisher' => 'Ese dominio ya pidió acceso. Si es tuyo y no lo ves, escribinos.']);
    }

    public function test_an_approved_platform_takes_a_key_that_works_once_shown(): void
    {
        $partner = ExchangePartner::factory()->active(['cases:read'])->create();

        $response = $this->actingAs($partner->user)
            ->post(route('developers.keys.issue', $partner))
            ->assertRedirect(route('developers.keys.index'))
            ->assertSessionHas('exchange_key');

        $key = $response->getSession()->get('exchange_key');

        $this->withToken($key)->getJson('/meidam/v1/cases')->assertOk();

        $second = $this->actingAs($partner->user)->post(route('developers.keys.issue', $partner))->getSession()->get('exchange_key');

        $this->assertSame(1, $partner->tokens()->count());
        $this->withToken($second)->getJson('/meidam/v1/cases')->assertOk();
    }

    public function test_only_the_requester_of_an_active_platform_takes_a_key(): void
    {
        $pending = ExchangePartner::factory()->create();
        $active = ExchangePartner::factory()->active()->create();

        $this->actingAs($pending->user)->post(route('developers.keys.issue', $pending))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('developers.keys.issue', $active))->assertForbidden();

        $this->assertSame(0, $active->tokens()->count());
    }

    public function test_staff_approve_with_the_chosen_abilities(): void
    {
        $partner = ExchangePartner::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.exchange-partners.index'))
            ->assertOk()
            ->assertSee($partner->publisher)
            ->assertSee('Aprobar');

        $this->actingAs($admin)
            ->post(route('admin.exchange-partners.approve', $partner), ['abilities' => ['cases:read', 'search']])
            ->assertRedirect(route('admin.exchange-partners.index'));

        $partner->refresh();

        $this->assertTrue($partner->isActive());
        $this->assertSame(['cases:read', 'search'], $partner->abilities);
        $this->assertSame($admin->id, $partner->approved_by);

        $this->actingAs($admin)
            ->post(route('admin.exchange-partners.approve', $partner), ['abilities' => ['delete:everything']])
            ->assertSessionHasErrors('abilities.0');
    }

    public function test_pausing_refuses_keys_at_once_and_revoking_deletes_them(): void
    {
        $partner = ExchangePartner::factory()->active()->create();
        $key = $partner->issueKey();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.exchange-partners.pause', $partner))->assertRedirect();
        $this->withToken($key)->getJson('/meidam/v1/cases')->assertForbidden();

        $this->actingAs($admin)->post(route('admin.exchange-partners.approve', $partner), ['abilities' => ['cases:read']])->assertRedirect();
        $this->withToken($key)->getJson('/meidam/v1/cases')->assertOk();

        $this->actingAs($admin)->post(route('admin.exchange-partners.revoke', $partner))->assertRedirect();

        $this->assertSame(ExchangePartnerStatus::Revoked, $partner->refresh()->status);
        $this->assertSame(0, $partner->tokens()->count());
        $this->withToken($key)->getJson('/meidam/v1/cases')->assertUnauthorized();
    }

    public function test_staff_see_every_call_a_partner_made(): void
    {
        $partner = ExchangePartner::factory()->active()->create();

        $this->withToken($partner->issueKey())->getJson('/meidam/v1/cases?type=found')->assertOk();

        $this->actingAs($this->admin())
            ->get(route('admin.exchange-partners.show', $partner))
            ->assertOk()
            ->assertSee('GET /meidam/v1/cases')
            ->assertSee('{"type":"found"}', false);
    }

    public function test_only_system_staff_manage_partners(): void
    {
        $partner = ExchangePartner::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('admin.exchange-partners.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('admin.exchange-partners.approve', $partner), ['abilities' => ['cases:read']])->assertForbidden();

        $this->assertTrue($partner->refresh()->isPending());
    }

    private function admin(): User
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        return $admin;
    }
}
