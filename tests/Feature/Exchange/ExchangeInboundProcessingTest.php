<?php

namespace Tests\Feature\Exchange;

use App\Enums\ExchangeInboundStatus;
use App\Http\Controllers\Admin\ExchangeInboundCasesController;
use App\Jobs\ScanComparisonsForPostJob;
use App\Models\ExchangeInboundCase;
use App\Models\ExchangePartner;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\ExchangeInboundBacklogTelegram;
use App\Services\Exchange\Inbound\InboundCasePublisher;
use App\Services\Exchange\Inbound\InboundCases;
use App\Services\Exchange\Inbound\InboundDuplicateFinder;
use App\Services\Exchange\Inbound\InboundPhotoFetcher;
use App\Services\Exchange\Inbound\PublicHostResolver;
use App\Settings\ExchangeSettings;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\Exchange\Concerns\BuildsInboundDocuments;
use Tests\TestCase;

#[CoversClass(InboundCases::class)]
#[CoversClass(InboundCasePublisher::class)]
#[CoversClass(InboundPhotoFetcher::class)]
#[CoversClass(InboundDuplicateFinder::class)]
#[CoversClass(ExchangeInboundCasesController::class)]
class ExchangeInboundProcessingTest extends TestCase
{
    use BuildsInboundDocuments, DatabaseTransactions;

    private ExchangePartner $partner;

    private User $bot;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
        Storage::fake('public');
        Cache::forget('meidam:inbound:backlog-alert');

        $this->bot = User::factory()->create();
        config(['biz.exchange.inbound.bot_user_id' => $this->bot->id]);

        $this->partner = $this->pushingPartner(['auto_publish' => true]);
        $this->fakeOutside();
    }

    public function test_a_trusted_partners_case_is_published_as_a_partner_found_post(): void
    {
        $inbound = $this->receive($this->document([
            'pet.description' => 'Muy dócil. Llamar al 11 5555-1234 o escribir a finder@example.com',
            'pet.photos' => [['url' => 'https://otraplataforma.org/fotos/a.jpg'], ['url' => 'https://otraplataforma.org/fotos/b.jpg']],
        ]));

        $this->assertSame(ExchangeInboundStatus::Published, $inbound->status);

        $post = $inbound->foundPet;
        $pet = $post->petable;

        $this->assertSame(Source::Partner, $post->source);
        $this->assertSame(Source::Partner, $pet->source);
        $this->assertSame($this->bot->id, $post->user_id);
        $this->assertSame(3, (int) $post->privacy_level);
        $this->assertSame(PostStatus::ACTIVE->value, $post->status);
        $this->assertSame('Otra Plataforma', $post->contact->firstname);
        $this->assertNull($post->contact->email);
        $this->assertNull($post->contact->mobile);
        $this->assertSame(3, (int) $pet->size);
        $this->assertSame('#654321', $pet->coat_color_1);
        $this->assertStringNotContainsString('5555', $pet->description);
        $this->assertStringNotContainsString('finder@example.com', $pet->description);
        $this->assertSame(-34.706, (float) $post->location->lat);
        $this->assertSame(2, $pet->allPhotos()->count());
        $this->assertFalse($post->isSharedWithPartners());
        $this->assertTrue($post->expires_at->isAfter(now()->addDays(59)));
        $this->assertSame($inbound->id, $pet->partnerCase()?->id);
        $this->assertDatabaseHas('form_submissions', ['event_id' => $inbound->event_id, 'reportable_id' => $post->id, 'reportable_type' => FoundPet::class]);
        Bus::assertDispatched(ScanComparisonsForPostJob::class);
    }

    public function test_cases_wait_for_review_unless_the_partner_is_trusted(): void
    {
        $this->partner->update(['auto_publish' => false]);

        $inbound = $this->receive($this->document());

        $this->assertSame(ExchangeInboundStatus::Held, $inbound->status);
        $this->assertNull($inbound->found_pet_id);
        $this->assertCount(1, Storage::disk('public')->files('uploads/'.$inbound->event_id));
    }

    public function test_a_likely_duplicate_is_flagged_and_held_even_for_a_trusted_partner(): void
    {
        $ours = $this->ourFoundPost(['size' => 3, 'coat_color_1' => '#654321', 'coat_color_2' => '#FFFFFF', 'coat_length' => 1, 'gender' => 'M', 'collar' => 'Y']);

        $inbound = $this->receive($this->document());

        $this->assertSame($ours->id, $inbound->duplicate_of_id);
        $this->assertSame(ExchangeInboundStatus::Held, $inbound->status);
    }

    public function test_a_case_without_any_downloadable_photo_fails_with_a_reason(): void
    {
        $inbound = $this->receive($this->document(['pet.photos' => [['url' => 'https://otraplataforma.org/rotas/a.jpg']]]));

        $this->assertSame(ExchangeInboundStatus::Failed, $inbound->status);
        $this->assertStringContainsString('foto', (string) $inbound->reason);
    }

    public function test_photos_on_private_hosts_are_never_fetched(): void
    {
        $this->mock(PublicHostResolver::class, fn ($mock) => $mock->shouldReceive('publicAddress')->andReturnNull());

        $inbound = $this->receive($this->document());

        $this->assertSame(ExchangeInboundStatus::Failed, $inbound->status);
        Http::assertNothingSent();
    }

    public function test_the_resolver_refuses_internal_addresses(): void
    {
        $resolver = new PublicHostResolver;

        $this->assertNull($resolver->publicAddress('127.0.0.1'));
        $this->assertNull($resolver->publicAddress('10.0.0.8'));
        $this->assertNull($resolver->publicAddress('169.254.169.254'));
        $this->assertSame('8.8.8.8', $resolver->publicAddress('8.8.8.8'));
    }

    public function test_a_new_push_updates_the_live_post_and_can_close_it(): void
    {
        $inbound = $this->receive($this->document());
        $post = $inbound->foundPet;

        $inbound = $this->receive($this->document([
            'pet.size' => 4,
            'pet.photos' => [['url' => 'https://otraplataforma.org/fotos/nueva.jpg']],
            'found_pet.storytelling' => 'Ya está más tranquilo.',
        ]));

        $this->assertSame($post->id, $inbound->found_pet_id);
        $this->assertSame(4, (int) $post->petable->refresh()->size);
        $this->assertSame('Ya está más tranquilo.', $post->refresh()->storytelling);
        $this->assertSame(1, $post->petable->allPhotos()->count());

        $this->receive($this->document(['found_pet.status' => 'R']));

        $this->assertSame(PostStatus::REUNITED->value, $post->refresh()->status);
        $this->assertSame(1, FoundPet::query()->where('source', Source::Partner->value)->count());
    }

    public function test_staff_approve_reject_and_restore_partner_cases(): void
    {
        $this->partner->update(['auto_publish' => false]);
        $admin = $this->admin();

        $held = $this->receive($this->document());

        $this->actingAs($admin)->get(route('admin.exchange-partners.index'))
            ->assertOk()
            ->assertSee('Recibidos')
            ->assertSee($held->reference())
            ->assertSee('https://otraplataforma.org/casos/F-5521', false);

        $this->actingAs($admin)->post(route('admin.exchange-inbound.approve', $held))->assertRedirect();
        $held->refresh();
        $this->assertSame(ExchangeInboundStatus::Published, $held->status);
        $this->assertSame($admin->id, $held->reviewed_by);
        $this->assertNotNull($held->foundPet);

        $this->actingAs($admin)->post(route('admin.exchange-inbound.approve', $held))->assertStatus(422);

        $other = $this->receive($this->document(['found_pet.origin.id' => 'F-77', 'found_pet.origin.url' => 'https://otraplataforma.org/casos/F-77']));
        $this->actingAs($admin)->post(route('admin.exchange-inbound.reject', $other), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('admin.exchange-inbound.reject', $other), ['reason' => 'La foto es de otro animal.'])->assertRedirect();
        $this->assertSame(ExchangeInboundStatus::Rejected, $other->refresh()->status);
        $this->assertSame('La foto es de otro animal.', $other->reason);

        $this->actingAs(User::factory()->create())->post(route('admin.exchange-inbound.approve', $other))->assertForbidden();
    }

    public function test_revoking_a_partner_hides_its_live_cases_until_staff_bring_them_back(): void
    {
        $admin = $this->admin();
        $inbound = $this->receive($this->document());
        $post = $inbound->foundPet;

        $this->actingAs($admin)->post(route('admin.exchange-partners.revoke', $this->partner))->assertRedirect();

        $inbound->refresh();
        $this->assertNotNull($inbound->hidden_at);
        $this->assertSame(PostStatus::DESISTED->value, $post->refresh()->status);
        $this->assertSame('withdrawn', app(InboundCases::class)->status($inbound)['status']);

        $this->actingAs($admin)->post(route('admin.exchange-inbound.restore', $inbound))->assertRedirect();

        $this->assertNull($inbound->refresh()->hidden_at);
        $this->assertSame(PostStatus::ACTIVE->value, $post->refresh()->status);
    }

    public function test_a_growing_queue_rings_telegram_once(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => '123']);
        $this->partner->update(['auto_publish' => false]);
        $settings = app(ExchangeSettings::class);
        $settings->backlogAlert = 2;
        $settings->save();

        foreach (['F-1', 'F-2', 'F-3'] as $id) {
            $this->receive($this->document(['found_pet.origin.id' => $id, 'found_pet.origin.url' => "https://otraplataforma.org/casos/{$id}"]));
        }

        Notification::assertSentOnDemandTimes(ExchangeInboundBacklogTelegram::class, 1);
    }

    public function test_staff_switch_receiving_and_set_how_a_partner_publishes(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.exchange-inbound.settings'), ['inbound_enabled' => '0', 'backlog_alert' => 5])->assertRedirect();
        $this->assertFalse(app(ExchangeSettings::class)->refresh()->inboundEnabled);

        $this->actingAs($admin)->post(route('admin.exchange-inbound.partner', $this->partner), [
            'auto_publish' => '0',
            'outbound_base_url' => 'https://otraplataforma.org/meidam/v1',
            'outbound_key' => 'su-clave',
        ])->assertRedirect(route('admin.exchange-partners.show', $this->partner));

        $this->partner->refresh();
        $this->assertFalse($this->partner->auto_publish);
        $this->assertSame('su-clave', $this->partner->outbound_key);
        $this->assertNotSame('su-clave', $this->partner->getRawOriginal('outbound_key'));

        $this->actingAs($admin)->post(route('admin.exchange-inbound.partner', $this->partner), ['auto_publish' => '1', 'outbound_base_url' => 'https://otraplataforma.org/meidam/v1'])->assertRedirect();
        $this->assertSame('su-clave', $this->partner->refresh()->outbound_key);

        $this->actingAs($admin)->post(route('admin.exchange-inbound.partner', $this->partner), ['auto_publish' => '1', 'outbound_base_url' => 'http://otraplataforma.org'])->assertSessionHasErrors('outbound_base_url');

        $this->actingAs($admin)->get(route('admin.exchange-partners.show', $this->partner))->assertOk()->assertSee('Casos que nos publica')->assertDontSee('su-clave');
    }

    /**
     * Pushes through the service and runs the processing the queue would.
     *
     * @param  array<string, mixed>  $document
     */
    private function receive(array $document): ExchangeInboundCase
    {
        $cases = app(InboundCases::class);
        $inbound = $cases->receive($this->partner, $document);
        $cases->process($inbound->refresh());

        return $inbound->refresh();
    }

    /**
     * @param  array<string, mixed>  $traits
     */
    private function ourFoundPost(array $traits): FoundPet
    {
        $pet = Pet::factory()->create(['species' => 'D', ...$traits]);
        $location = Location::factory()->create(['state' => 'Buenos Aires', 'city' => 'Lanús', 'lat' => -34.707, 'lng' => -58.391]);

        return FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'species' => 'D',
            'status' => PostStatus::ACTIVE->value,
            'found_at' => now()->subDays(3),
            'location_id' => $location->id,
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
