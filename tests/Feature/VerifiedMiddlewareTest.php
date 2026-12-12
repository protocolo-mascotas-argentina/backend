<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(User::class)]
class VerifiedMiddlewareTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unverified_user_cannot_submit_dog_credentials_form(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->post(route('credential-dogs.store'), [
            'name' => 'Test Dog',
        ]);

        $response->assertRedirect(route('verification.notice'));
    }

    public function test_verified_user_can_access_form_submission(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('lost-dogs.store'), [
            'name' => 'Test Dog',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect();
        $this->assertNotEquals(route('verification.notice'), $response->headers->get('Location'));
    }

    public function test_unverified_user_sees_verification_notice_page(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->get(route('verification.notice'));

        $response->assertStatus(200);
        $response->assertSee('Verificá tu email');
        $response->assertSee('Reenviar Email de Verificación');
    }

    public function test_verified_user_is_redirected_away_from_verification_notice(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('verification.notice'));

        $response->assertRedirect(route('dashboard'));
    }
}
