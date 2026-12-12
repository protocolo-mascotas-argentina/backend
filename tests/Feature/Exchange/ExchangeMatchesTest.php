<?php

namespace Tests\Feature\Exchange;

use App\Http\Controllers\Exchange\MatchesController;
use App\Http\Requests\Admin\ResolveExchangeMatchProposalRequest;
use App\Http\Requests\Exchange\StoreExchangeMatchRequest;
use App\Models\ExchangeMatchProposal;
use App\Models\ExchangePartner;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(MatchesController::class)]
#[CoversClass(StoreExchangeMatchRequest::class)]
#[CoversClass(ResolveExchangeMatchProposalRequest::class)]
#[CoversClass(ExchangeMatchProposal::class)]
class ExchangeMatchesTest extends TestCase
{
    use DatabaseTransactions;

    private ExchangePartner $partner;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        config(['biz.exchange.enabled' => true, 'biz.exchange.publisher' => 'misionmascota.org']);

        $this->partner = ExchangePartner::factory()->active()->create(['publisher' => 'otraplataforma.org']);
        $this->key = $this->partner->issueKey();
    }

    public function test_a_partner_proposes_a_coincidence_and_gets_a_receipt(): void
    {
        $post = $this->sharedLost();

        $response = $this->propose($this->proposal($post))->assertStatus(202)->assertJsonPath('status', 'received');
        $proposal = ExchangeMatchProposal::query()->sole();

        $this->assertSame($proposal->reference(), $response->json('id'));
        $this->assertStringStartsWith('MMI ', $proposal->reference());
        $this->assertTrue($proposal->post->is($post));
        $this->assertSame('F-5521', $proposal->candidate_id);
        $this->assertSame(87, $proposal->score);
        $this->assertSame('Misma mancha blanca en el pecho.', $proposal->note);
        $this->assertTrue($proposal->isPending());
    }

    public function test_proposing_the_same_pair_again_returns_the_same_receipt(): void
    {
        $post = $this->sharedLost();

        $first = $this->propose($this->proposal($post))->json('id');
        $second = $this->propose($this->proposal($post))->assertStatus(202)->json('id');

        $this->assertSame($first, $second);
        $this->assertSame(1, ExchangeMatchProposal::query()->count());
    }

    public function test_the_case_must_be_ours_and_the_candidate_theirs(): void
    {
        $post = $this->sharedLost();

        $proposal = $this->proposal($post);
        $proposal['case']['publisher'] = 'otraplataforma.org';

        $this->propose($proposal)->assertStatus(400)->assertJson(['errors' => ['case.publisher' => ['Se espera misionmascota.org.']]]);

        $proposal = $this->proposal($post);
        $proposal['candidate']['publisher'] = 'tercera.org';

        $this->propose($proposal)->assertStatus(400)->assertJson(['errors' => ['candidate.publisher' => ['Se espera otraplataforma.org.']]]);

        $this->assertSame(0, ExchangeMatchProposal::query()->count());
    }

    public function test_a_case_we_dont_share_is_not_found(): void
    {
        $optedOut = $this->sharedLost(['exchange_opted_out_at' => now()]);

        $this->propose($this->proposal($optedOut))->assertNotFound()->assertJsonPath('type', 'urn:meidam-ar:problem:not-found');

        $unknown = $this->proposal($this->sharedLost());
        $unknown['case']['id'] = 'MMN 999999999';

        $this->propose($unknown)->assertNotFound();
    }

    public function test_an_incomplete_proposal_is_an_invalid_request(): void
    {
        $this->propose(['case' => ['publisher' => 'misionmascota.org'], 'score' => 140])
            ->assertStatus(400)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:meidam-ar:problem:invalid-request')
            ->assertJsonPath('errors.score.0', 'score admite de 0 a 100.')
            ->assertJsonPath('errors.candidate.0', 'Falta candidate: el origen de tu caso.');
    }

    public function test_proposing_needs_the_matches_ability(): void
    {
        $key = ExchangePartner::factory()->active(['cases:read', 'search'])->create()->issueKey();

        $this->withToken($key)->postJson('/meidam/v1/matches', $this->proposal($this->sharedLost()))
            ->assertForbidden()
            ->assertJsonPath('detail', 'La clave no tiene el permiso matches:write.');
    }

    public function test_staff_review_or_discard_what_partners_proposed(): void
    {
        $post = $this->sharedLost();
        $this->propose($this->proposal($post))->assertStatus(202);
        $proposal = ExchangeMatchProposal::query()->sole();

        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        $this->actingAs($admin)
            ->get(route('admin.exchange-partners.index'))
            ->assertOk()
            ->assertSee('Coincidencias propuestas por otras plataformas')
            ->assertSee($proposal->reference())
            ->assertSee('https://otraplataforma.org/casos/F-5521', false);

        $this->actingAs($admin)
            ->post(route('admin.exchange-partners.proposals.resolve', $proposal), ['status' => 'discarded'])
            ->assertRedirect(route('admin.exchange-partners.index'));

        $proposal->refresh();

        $this->assertSame(ExchangeMatchProposal::DISCARDED, $proposal->status);
        $this->assertSame($admin->id, $proposal->reviewed_by);

        $this->actingAs($admin)->get(route('admin.exchange-partners.index'))->assertDontSee('Coincidencias propuestas por otras plataformas');
        $this->actingAs($admin)->post(route('admin.exchange-partners.proposals.resolve', $proposal), ['status' => 'whatever'])->assertSessionHasErrors('status');
        $this->actingAs(User::factory()->create())->post(route('admin.exchange-partners.proposals.resolve', $proposal), ['status' => 'reviewed'])->assertForbidden();
    }

    private function propose(array $proposal): TestResponse
    {
        return $this->withToken($this->key)->postJson('/meidam/v1/matches', $proposal);
    }

    /**
     * @return array<string, mixed>
     */
    private function proposal(LostPet $post): array
    {
        return [
            'case' => ['publisher' => 'misionmascota.org', 'id' => $post->petable->reference(), 'url' => route('pet.profile', $post->petable)],
            'candidate' => ['publisher' => 'otraplataforma.org', 'id' => 'F-5521', 'url' => 'https://otraplataforma.org/casos/F-5521'],
            'score' => 87,
            'note' => 'Misma mancha blanca en el pecho.',
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function sharedLost(array $attributes = []): LostPet
    {
        $pet = Pet::factory()->create(['species' => 'D']);

        return LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            ...$attributes,
        ])->refresh();
    }
}
