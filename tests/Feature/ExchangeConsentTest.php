<?php

namespace Tests\Feature;

use App\Console\Commands\AnnounceExchangeConsent;
use App\Enums\NotificationType;
use App\Http\Controllers\ExchangeConsentController;
use App\Http\Requests\UpdateExchangeConsentRequest;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Legal\PrivacyArchive;
use App\Traits\HasExchangeConsent;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use App\View\Components\Pet\V2\OwnerTools;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ExchangeConsentController::class)]
#[CoversClass(UpdateExchangeConsentRequest::class)]
#[CoversClass(HasExchangeConsent::class)]
#[CoversClass(OwnerTools::class)]
#[CoversClass(AnnounceExchangeConsent::class)]
class ExchangeConsentTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * An unpaid lost post renders the checkout instead of the owner tools.
     *
     * @var array<string, mixed>
     */
    private const array LIVE_PAID_POST = ['expires_at' => '2099-01-01 00:00:00'];

    public function test_a_post_is_shared_until_its_owner_says_no(): void
    {
        [$owner, $pet] = $this->ownedPost(LostPet::class);

        $this->assertTrue($pet->lostPet->isSharedWithPartners());

        $this->actingAs($owner)
            ->from(route('pet.profile', $pet))
            ->post(route('pet.exchange-consent.update', $pet), ['shared' => 0])
            ->assertRedirect(route('pet.profile', $pet))
            ->assertSessionHas('exchange_consent');

        $this->assertNotNull($pet->lostPet->refresh()->exchange_opted_out_at);
        $this->assertFalse($pet->lostPet->isSharedWithPartners());

        $this->actingAs($owner)->post(route('pet.exchange-consent.update', $pet), ['shared' => 1])->assertRedirect();

        $this->assertTrue($pet->lostPet->refresh()->isSharedWithPartners());
    }

    public function test_found_and_seen_owners_decide_too(): void
    {
        foreach ([FoundPet::class, SeenPet::class] as $model) {
            [$owner, $pet] = $this->ownedPost($model);

            $this->actingAs($owner)->post(route('pet.exchange-consent.update', $pet), ['shared' => 0])->assertRedirect();

            $this->assertFalse($pet->getCasePost()->refresh()->isSharedWithPartners(), "{$model} kept sharing.");
        }
    }

    public function test_the_decision_is_logged(): void
    {
        [$owner, $pet] = $this->ownedPost(LostPet::class);

        $this->actingAs($owner)->post(route('pet.exchange-consent.update', $pet), ['shared' => 0]);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => LostPet::class,
            'subject_id' => $pet->lostPet->id,
            'causer_id' => $owner->id,
            'description' => 'pidió no compartir el caso con otras plataformas',
        ]);
    }

    public function test_a_moderator_can_act_on_the_owners_behalf(): void
    {
        [, $pet] = $this->ownedPost(LostPet::class);

        Permission::findOrCreate('manage posts');
        $moderator = User::factory()->create();
        $moderator->givePermissionTo('manage posts');

        $this->actingAs($moderator)->post(route('pet.exchange-consent.update', $pet), ['shared' => 0])->assertRedirect();

        $this->assertFalse($pet->lostPet->refresh()->isSharedWithPartners());
    }

    public function test_nobody_else_decides(): void
    {
        [, $pet] = $this->ownedPost(LostPet::class);

        $this->actingAs(User::factory()->create())
            ->post(route('pet.exchange-consent.update', $pet), ['shared' => 0])
            ->assertForbidden();

        auth()->logout();

        $this->post(route('pet.exchange-consent.update', $pet), ['shared' => 0])->assertForbidden();

        $this->assertTrue($pet->lostPet->refresh()->isSharedWithPartners());
    }

    public function test_the_choice_is_required(): void
    {
        [$owner, $pet] = $this->ownedPost(LostPet::class);

        $this->actingAs($owner)
            ->post(route('pet.exchange-consent.update', $pet), [])
            ->assertSessionHasErrors('shared');
    }

    public function test_imported_posts_are_never_shared_and_offer_no_choice(): void
    {
        [$owner, $pet] = $this->ownedPost(LostPet::class, ['source' => Source::Instagram, ...self::LIVE_PAID_POST]);

        $this->assertFalse($pet->lostPet->isSharedWithPartners());
        $this->assertFalse(LostPet::query()->sharedWithPartners()->whereKey($pet->lostPet->id)->exists());

        $this->actingAs($owner)
            ->post(route('pet.exchange-consent.update', $pet), ['shared' => 1])
            ->assertForbidden();

        $this->actingAs($owner)->get(route('pet.profile', $pet))->assertOk()->assertDontSee('Otras plataformas');
    }

    public function test_the_scope_keeps_only_shareable_posts(): void
    {
        [, $shared] = $this->ownedPost(LostPet::class);
        [, $optedOut] = $this->ownedPost(LostPet::class, ['exchange_opted_out_at' => now()]);

        $ids = LostPet::query()->sharedWithPartners()->pluck('id');

        $this->assertContains($shared->lostPet->id, $ids);
        $this->assertNotContains($optedOut->lostPet->id, $ids);
    }

    public function test_the_owner_sees_the_choice_on_the_post(): void
    {
        [$owner, $pet] = $this->ownedPost(LostPet::class, self::LIVE_PAID_POST);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Otras plataformas')
            ->assertSee('No quiero que se comparta')
            ->assertSee(route('pet.exchange-consent.update', $pet), false);

        $pet->lostPet->update(['exchange_opted_out_at' => now()]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertSee('El caso se muestra solo en Misión Mascota')
            ->assertSee('Compartirlo en más lugares');
    }

    public function test_strangers_dont_see_the_choice(): void
    {
        [, $pet] = $this->ownedPost(LostPet::class, self::LIVE_PAID_POST);

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee(route('pet.exchange-consent.update', $pet), false);
    }

    public function test_the_announcement_bells_each_shared_post_once(): void
    {
        [$owner, $pet] = $this->ownedPost(LostPet::class);
        [$finder, $found] = $this->ownedPost(FoundPet::class);

        $this->artisan('app:announce-exchange-consent')->assertSuccessful();

        $bell = $owner->notifications()->sole();

        $this->assertSame(NotificationType::PostLifecycle->value, $bell->data['type']);
        $this->assertSame('Toby puede llegar a otras plataformas', $bell->data['title']);
        $this->assertSame(route('pet.profile', $pet).'#intercambio', $bell->data['url']);
        $this->assertStringContainsString('Nunca tus datos de contacto', $bell->data['body']);
        $this->assertSame(1, $finder->notifications()->count());

        $this->artisan('app:announce-exchange-consent')->assertSuccessful();

        $this->assertSame(1, $owner->notifications()->count(), 'A second run must not bell again.');
        $this->assertSame(1, $finder->notifications()->count());
    }

    public function test_the_announcement_skips_posts_that_wont_be_shared(): void
    {
        [$optedOut] = $this->ownedPost(LostPet::class, ['exchange_opted_out_at' => now()]);
        [$imported] = $this->ownedPost(LostPet::class, ['source' => Source::Instagram]);
        [$stale, $stalePet] = $this->ownedPost(LostPet::class);

        LostPet::query()->whereKey($stalePet->lostPet->id)->update(['updated_at' => now()->subDays(181)]);

        $this->artisan('app:announce-exchange-consent')->assertSuccessful();

        foreach ([$optedOut, $imported, $stale] as $user) {
            $this->assertSame(0, $user->notifications()->count());
        }
    }

    public function test_a_dry_run_sends_nothing(): void
    {
        [$owner] = $this->ownedPost(LostPet::class);

        $this->artisan('app:announce-exchange-consent', ['--dry-run' => true])
            ->expectsOutputToContain('Se enviarían')
            ->assertSuccessful();

        $this->assertSame(0, $owner->notifications()->count());
    }

    public function test_every_case_form_asks_with_sharing_preselected(): void
    {
        $owner = User::factory()->create();

        foreach (['lost-dogs.create', 'lost-cats.create', 'found-dogs.create', 'found-cats.create', 'seen-dogs.create', 'seen-cats.create', 'seen-pets.create'] as $form) {
            $this->actingAs($owner)
                ->get(route($form))
                ->assertOk()
                ->assertSee('name="exchange_optin"', false)
                ->assertSee('<option value="Y" selected>', false)
                ->assertSee('Nunca tus datos de contacto');
        }
    }

    public function test_the_privacy_policy_explains_the_sharing(): void
    {
        $policy = app(PrivacyArchive::class)->live();

        $this->assertStringContainsString('**Otras plataformas de búsqueda.**', $policy);
        $this->assertStringContainsString('Nunca reciben tus datos de contacto', $policy);
        $this->assertStringContainsString('24 horas', $policy);
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @param  array<string, mixed>  $attributes
     * @return array{User, Pet}
     */
    private function ownedPost(string $model, array $attributes = []): array
    {
        $owner = User::factory()->create();
        $pet = Pet::factory()->create(['name' => 'Toby']);

        $model::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'user_id' => $owner->id,
            ...$attributes,
        ]);

        return [$owner, $pet->refresh()];
    }
}
