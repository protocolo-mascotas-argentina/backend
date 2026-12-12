<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ServiceProductCode;
use App\Events\OrderPaid;
use App\Http\Controllers\CredentialReissueController;
use App\Http\Controllers\CredentialRenewalController;
use App\Models\Order;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\PetCredentialRevision;
use App\Models\User;
use App\Services\Credential\CredentialIssuer;
use App\Utils\Enums\CredentialPlan;
use App\Utils\Enums\CredentialStatus;
use Database\Seeders\ServiceProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CredentialRenewalController::class)]
#[CoversClass(CredentialReissueController::class)]
#[CoversClass(CredentialIssuer::class)]
class CredentialRenewalAndReissueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->seed(ServiceProductSeeder::class);
    }

    private function ownedCredential(User $owner, array $overrides = []): PetCredential
    {
        return PetCredential::factory()
            ->forPet(Pet::factory()->create(['name' => 'Rocco']))
            ->create(array_merge(['user_id' => $owner->id, 'pet_name' => 'Rocco'], $overrides));
    }

    public function test_a_renewal_inside_the_grace_window_continues_the_old_period(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $expiredAt = now()->subDays(5)->startOfDay();

        $credential = $this->ownedCredential($owner, [
            'expires_at' => $expiredAt,
            'status' => CredentialStatus::Grace,
            'reminders_sent' => ['30', '7'],
        ]);

        $this->actingAs($owner)->post(
            route('credential.renew.store', ['petCredential' => $credential->token]),
            ['plan' => CredentialPlan::Annual->value]
        )->assertRedirect();

        $order = Order::query()->firstOrFail();
        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        OrderPaid::dispatch($order);

        $credential->refresh();

        $this->assertSame(CredentialStatus::Active, $credential->status);
        $this->assertSame(
            $expiredAt->copy()->addYear()->toDateString(),
            $credential->expires_at->toDateString()
        );
        $this->assertNull($credential->reminders_sent);
    }

    public function test_a_renewal_after_the_grace_window_starts_today(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        $credential = $this->ownedCredential($owner, [
            'expires_at' => now()->subDays(90),
            'status' => CredentialStatus::Expired,
        ]);

        resolve(CredentialIssuer::class)->renew($credential, CredentialPlan::Annual);

        $this->assertSame(
            now()->addYear()->toDateString(),
            $credential->refresh()->expires_at->toDateString()
        );
    }

    public function test_only_the_family_may_renew(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $stranger = User::factory()->create(['email_verified_at' => now()]);

        $credential = $this->ownedCredential($owner);

        $this->actingAs($stranger)
            ->get(route('credential.renew.show', ['petCredential' => $credential->token]))
            ->assertForbidden();
    }

    public function test_cosmetic_edits_are_free_and_immediate(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = $this->ownedCredential($owner, ['story' => 'Vieja historia']);

        $this->actingAs($owner)->put(
            route('credential.update', ['petCredential' => $credential->token]),
            [
                'story' => 'Llegó a casa un martes de lluvia.',
                'pet_name' => $credential->pet_name,
                'gender' => $credential->gender,
            ]
        )->assertRedirect();

        $credential->refresh();

        $this->assertSame('Llegó a casa un martes de lluvia.', $credential->story);
        $this->assertSame(1, $credential->version);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_the_first_correction_inside_the_window_costs_nothing(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = $this->ownedCredential($owner, [
            'pet_name' => 'Roco',
            'registered_at' => now()->subDays(3),
        ]);

        $this->actingAs($owner)->put(
            route('credential.update', ['petCredential' => $credential->token]),
            ['pet_name' => 'Rocco']
        )->assertRedirect();

        $credential->refresh();

        $this->assertSame('Rocco', $credential->pet_name);
        $this->assertSame(2, $credential->version);
        $this->assertNotNull($credential->free_correction_used_at);
        $this->assertSame(0, Order::query()->count());
        $this->assertTrue(PetCredentialRevision::query()->firstOrFail()->fee_waived);
    }

    public function test_the_second_correction_is_charged_for(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = $this->ownedCredential($owner, [
            'pet_name' => 'Roco',
            'registered_at' => now()->subDays(3),
            'free_correction_used_at' => now()->subDay(),
        ]);

        $this->actingAs($owner)->put(
            route('credential.update', ['petCredential' => $credential->token]),
            ['pet_name' => 'Rocco']
        )->assertRedirect();

        $this->assertSame('Roco', $credential->refresh()->pet_name);
        $this->assertSame(4500 * 100, Order::query()->firstOrFail()->total_cents);
    }

    public function test_identity_edits_wait_for_a_paid_reissue_once_the_window_closed(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = $this->ownedCredential($owner, [
            'pet_name' => 'Roco',
            'registered_at' => now()->subMonths(6),
        ]);

        $this->actingAs($owner)->put(
            route('credential.update', ['petCredential' => $credential->token]),
            ['pet_name' => 'Rocco']
        )->assertRedirect();

        $this->assertSame('Roco', $credential->refresh()->pet_name);

        $order = Order::query()->firstOrFail();
        $this->assertSame(4500 * 100, $order->total_cents);

        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        OrderPaid::dispatch($order);

        $credential->refresh();

        $this->assertSame('Rocco', $credential->pet_name);
        $this->assertSame(2, $credential->version);
        $this->assertSame('Rocco', $credential->petable->name);

        $revision = PetCredentialRevision::query()->firstOrFail();
        $this->assertSame(1, $revision->version);
        $this->assertSame('Roco', $revision->snapshot['pet_name']);
    }

    public function test_renewing_costs_less_than_issuing(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = $this->ownedCredential($owner);

        $this->actingAs($owner)->post(
            route('credential.renew.store', ['petCredential' => $credential->token]),
            ['plan' => CredentialPlan::Annual->value]
        )->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertSame(7500 * 100, $order->total_cents);
        $this->assertSame(
            ServiceProductCode::CredentialRenewal1y->value,
            $order->items()->firstOrFail()->code
        );
    }

    public function test_a_second_pet_of_the_same_family_pays_less(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        $this->ownedCredential($owner);
        $second = $this->ownedCredential($owner);

        $this->actingAs($owner)->post(
            route('credential.renew.store', ['petCredential' => $second->token]),
            ['plan' => CredentialPlan::Annual->value]
        )->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertSame(7500 * 100, $order->subtotal_cents);
        $this->assertSame(3750 * 100, $order->discount_cents);
        $this->assertSame(3750 * 100, $order->total_cents);
        $this->assertSame(50, $order->meta['additional_pet_discount_percent']);
    }

    public function test_the_first_pet_of_a_family_pays_full_price(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = $this->ownedCredential($owner);

        $this->actingAs($owner)->post(
            route('credential.renew.store', ['petCredential' => $credential->token]),
            ['plan' => CredentialPlan::Annual->value]
        )->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertSame(0, $order->discount_cents);
        $this->assertSame(7500 * 100, $order->total_cents);
    }

    public function test_an_operator_can_correct_a_card_without_charging_for_it(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = $this->ownedCredential($owner, ['pet_name' => 'Roco']);

        resolve(CredentialIssuer::class)->reissue(
            credential: $credential,
            changes: ['pet_name' => 'Rocco'],
            reason: 'Error de transcripción nuestro',
            feeWaived: true,
        );

        $credential->refresh();

        $this->assertSame('Rocco', $credential->pet_name);
        $this->assertTrue(PetCredentialRevision::query()->firstOrFail()->fee_waived);
        $this->assertSame(0, Order::query()->count());
    }
}
