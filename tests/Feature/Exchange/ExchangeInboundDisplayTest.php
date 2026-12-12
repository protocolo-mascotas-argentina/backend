<?php

namespace Tests\Feature\Exchange;

use App\Enums\ExchangeInboundStatus;
use App\Http\Controllers\DeveloperKeysController;
use App\Jobs\Exchange\SendOutboundMatchJob;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\ExchangeInboundCase;
use App\Models\ExchangeOutboundMatch;
use App\Models\ExchangePartner;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\User;
use App\Services\ContactUnlock\ContactUnlockGate;
use App\Services\Exchange\Inbound\OutboundMatchSender;
use App\Services\Inbox\Inbox;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use App\View\Components\ContactUnlock\Card;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\Exchange\Concerns\BuildsInboundDocuments;
use Tests\TestCase;

#[CoversClass(Card::class)]
#[CoversClass(Inbox::class)]
#[CoversClass(ContactUnlockGate::class)]
#[CoversClass(OutboundMatchSender::class)]
#[CoversClass(DeveloperKeysController::class)]
class ExchangeInboundDisplayTest extends TestCase
{
    use BuildsInboundDocuments, DatabaseTransactions;

    private ExchangePartner $partner;

    private ExchangeInboundCase $inbound;

    private FoundPet $post;

    protected function setUp(): void
    {
        parent::setUp();

        $this->partner = $this->pushingPartner();
        [$this->inbound, $this->post] = $this->publishedPartnerCase();
    }

    public function test_the_post_shows_its_source_and_sends_contact_to_the_partner(): void
    {
        $this->get(route('pet.profile', $this->post->petable))
            ->assertOk()
            ->assertSee('Fuente: Otra Plataforma')
            ->assertSee('Ver el caso en Otra Plataforma')
            ->assertSee('https://otraplataforma.org/casos/F-5521', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee('data-inbox-cta', false)
            ->assertDontSee('Iniciá sesión para escribirle a la familia');
    }

    public function test_our_own_posts_keep_their_contact_block(): void
    {
        $pet = Pet::factory()->create();
        FoundPet::factory()->create(['petable_id' => $pet->id, 'petable_type' => Pet::class, 'status' => PostStatus::ACTIVE->value]);

        $this->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('data-inbox-cta', false)
            ->assertDontSee('data-partner-contact', false)
            ->assertDontSee('noindex, follow', false);
    }

    public function test_nobody_can_open_a_thread_with_the_bot(): void
    {
        $user = User::factory()->create();

        $this->assertSame(
            'Este caso lo publica otra plataforma: escribí desde el enlace al caso original.',
            app(Inbox::class)->startBlocker($user, $this->post),
        );

        $threads = Conversation::query()->count();

        $this->actingAs($user)
            ->post(route('inbox.start', $this->post->petable), ['body' => 'Hola, creo que es mi perro.'])
            ->assertSessionHas('error', 'Este caso lo publica otra plataforma: escribí desde el enlace al caso original.');

        $this->assertSame($threads, Conversation::query()->count());
    }

    public function test_a_matching_family_is_sent_to_the_partner_never_to_contact_details(): void
    {
        [$owner, $lost] = $this->lostPostOf();
        $comparison = $this->comparisonWith($lost);

        $pair = app(ContactUnlockGate::class)->pairOf($owner, $comparison);
        $this->assertSame('withheld', app(ContactUnlockGate::class)->verdict($owner, $pair)->value);

        $this->actingAs($owner)
            ->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('data-contact-unlock="partner"', false)
            ->assertSee('Ver el caso en Otra Plataforma');
    }

    public function test_a_verified_coincidence_is_sent_to_the_partners_matches_endpoint(): void
    {
        Http::preventStrayRequests();
        Http::fake(['otraplataforma.org/meidam/v1/matches' => Http::response(['id' => 'P-88', 'status' => 'received'], 202)]);
        $this->partner->update(['outbound_base_url' => 'https://otraplataforma.org/meidam/v1', 'outbound_key' => 'clave-de-ellos']);
        [, $lost] = $this->lostPostOf();
        $comparison = $this->comparisonWith($lost);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.exchange-inbound.send-match', [$this->inbound, $comparison]), ['note' => 'Misma mancha. Llamame al 11 5555-1234'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $sent = ExchangeOutboundMatch::query()->sole();

        $this->assertSame(ExchangeOutboundMatch::SENT, $sent->status);
        $this->assertSame('P-88', $sent->receipt);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer clave-de-ellos')
            && $request['case'] === ['publisher' => 'otraplataforma.org', 'id' => 'F-5521', 'url' => 'https://otraplataforma.org/casos/F-5521']
            && $request['candidate']['id'] === $lost->petable->reference()
            && $request['score'] === 92
            && ! str_contains((string) $request['note'], '5555'));

        $this->actingAs($admin)->post(route('admin.exchange-inbound.send-match', [$this->inbound, $comparison]))->assertRedirect();
        Http::assertSentCount(1);
    }

    public function test_a_coincidence_is_not_sent_without_the_partners_address_or_the_familys_consent(): void
    {
        Bus::fake([SendOutboundMatchJob::class]);
        [, $lost] = $this->lostPostOf();
        $comparison = $this->comparisonWith($lost);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.exchange-inbound.send-match', [$this->inbound, $comparison]))
            ->assertSessionHas('error', 'Falta cargar la dirección y la clave de la plataforma.');

        $this->partner->update(['outbound_base_url' => 'https://otraplataforma.org/meidam/v1', 'outbound_key' => 'clave-de-ellos']);
        $lost->update(['exchange_opted_out_at' => now()]);

        $this->actingAs($admin)->post(route('admin.exchange-inbound.send-match', [$this->inbound, $comparison]))
            ->assertSessionHas('error', 'La familia no comparte su caso con otras plataformas.');

        $this->assertSame(0, ExchangeOutboundMatch::query()->count());
        Bus::assertNotDispatched(SendOutboundMatchJob::class);
    }

    public function test_the_developer_accepts_the_publishing_terms_before_pushing(): void
    {
        $this->partner->update(['write_terms_accepted_at' => null]);
        $developer = $this->partner->user;

        $this->actingAs($developer)->get(route('developers.keys.index'))
            ->assertOk()
            ->assertSee('Aceptar las condiciones de publicación');

        $this->actingAs($developer)->post(route('developers.keys.write-terms', $this->partner), [])->assertSessionHasErrors('write_terms');
        $this->actingAs(User::factory()->create())->post(route('developers.keys.write-terms', $this->partner), ['write_terms' => '1'])->assertForbidden();

        $this->actingAs($developer)->post(route('developers.keys.write-terms', $this->partner), ['write_terms' => '1'])
            ->assertRedirect(route('developers.keys.index'));

        $this->assertNotNull($this->partner->refresh()->write_terms_accepted_at);
        $this->assertFalse($this->partner->needsWriteTerms());

        $reader = ExchangePartner::factory()->active(['cases:read'])->create(['user_id' => $developer->id]);
        $this->actingAs($developer)->post(route('developers.keys.write-terms', $reader), ['write_terms' => '1'])->assertForbidden();
    }

    /**
     * @return array{0: ExchangeInboundCase, 1: FoundPet}
     */
    private function publishedPartnerCase(): array
    {
        $pet = Pet::factory()->create(['species' => 'D', 'source' => Source::Partner]);
        $post = FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'source' => Source::Partner,
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 3,
            'contact_id' => Contact::factory()->create(['firstname' => 'Otra Plataforma', 'email' => null, 'mobile' => null])->id,
        ]);

        $inbound = ExchangeInboundCase::factory()->create([
            'exchange_partner_id' => $this->partner->id,
            'origin_id' => 'F-5521',
            'origin_url' => 'https://otraplataforma.org/casos/F-5521',
            'status' => ExchangeInboundStatus::Published,
            'found_pet_id' => $post->id,
        ]);

        return [$inbound, $post->refresh()];
    }

    /**
     * @return array{0: User, 1: LostPet}
     */
    private function lostPostOf(): array
    {
        $owner = User::factory()->create();
        $lost = LostPet::factory()->create([
            'petable_id' => Pet::factory()->create(['species' => 'D'])->id,
            'petable_type' => Pet::class,
            'user_id' => $owner->id,
            'status' => PostStatus::ACTIVE->value,
            'contact_id' => Contact::factory(),
        ]);

        return [$owner, $lost->refresh()];
    }

    private function comparisonWith(LostPet $lost): PetComparison
    {
        return PetComparison::create([
            'lost_pet_id' => $lost->id,
            'found_pet_id' => $this->post->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);
    }

    private function admin(): User
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        return $admin;
    }
}
