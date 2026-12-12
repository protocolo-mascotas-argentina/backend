<?php

namespace Tests\Feature\MobileApp;

use App\Http\Controllers\API\V1\AppStaffController;
use App\Http\Controllers\AppLinkController;
use App\Models\AppStaffKey;
use App\Models\User;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppStaff;
use App\Settings\MobileAppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Staff link a key their phone made for staff tools alone, with a one-use
 * code from Mi cuenta; every request after that is signed with the key and
 * checked against the account's permissions at that moment.
 */
#[CoversClass(AppStaff::class)]
#[CoversClass(AppStaffController::class)]
#[CoversClass(AppLinkController::class)]
class AppStaffLinkTest extends TestCase
{
    use RefreshDatabase;

    private string $secretKey;

    private string $staffKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        MobileAppSettings::fake(['accountLink' => true]);
        Permission::findOrCreate(AppStaff::PERMISSION);

        [$this->secretKey, $this->staffKey] = $this->keypair();
    }

    public function test_the_app_reads_whether_accounts_can_link(): void
    {
        $this->getJson(route('api.v1.app-cases.config'))->assertOk()->assertJson(['account' => true, 'staff' => true])->assertJsonStructure(['review_hours']);
    }

    public function test_staff_get_a_one_use_code_and_the_phone_links_with_it(): void
    {
        $staff = $this->staff();
        $code = $this->codeFor($staff);

        $this->assertMatchesRegularExpression('/^['.AppStaff::ALPHABET.']{8}$/', $code);

        $this->link(strtolower(substr($code, 0, 4).' '.substr($code, 4)), 'Moto de Ana')
            ->assertCreated()
            ->assertJson(['name' => 'Moto de Ana', 'user' => $staff->name]);

        $key = AppStaffKey::query()->sole();
        $this->assertSame($staff->id, $key->user_id);
        $this->assertSame($this->staffKey, $key->staff_key);

        [$otherSecret, $otherKey] = $this->keypair();
        $this->link($code, 'Otro', $otherSecret, $otherKey)->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_a_code_expires_and_a_new_one_replaces_it(): void
    {
        $staff = $this->staff();
        $first = $this->codeFor($staff);
        $second = $this->codeFor($staff);

        $this->link($first)->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->travel(AppStaff::CODE_MINUTES + 1)->minutes();
        $this->link($second)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame(0, AppStaffKey::query()->count());
    }

    public function test_any_account_sees_the_page_while_switched_on_and_the_old_address_moves(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))->get(route('app-link.show'))->assertOk()->assertSee('Pedir un código');
        $this->get('/mi-cuenta/telefonos-del-equipo')->assertRedirect('/mi-cuenta/app-del-telefono');

        MobileAppSettings::fake(['accountLink' => false]);
        $this->actingAs($this->staff())->get(route('app-link.show'))->assertNotFound();
    }

    public function test_linking_refuses_while_switched_off_or_badly_signed(): void
    {
        $code = $this->codeFor($this->staff());

        [$wrongSecret] = $this->keypair();
        $this->link($code, 'Moto', $wrongSecret)->assertUnprocessable();

        MobileAppSettings::fake(['accountLink' => false]);
        $this->link($code)->assertStatus(503);
        $this->assertSame(0, AppStaffKey::query()->count());
    }

    public function test_any_account_links_and_learns_whether_its_sightings_skip_review(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->link($this->codeFor($user))->assertCreated()->assertJson(['staff' => false, 'skips_review' => true, 'why_not' => null]);
        $this->signed('me')->assertOk()->assertJson(['staff' => false, 'skips_review' => true]);
    }

    public function test_an_unverified_account_links_but_still_waits(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->link($this->codeFor($user))->assertCreated()->assertJson(['skips_review' => false])->assertJsonPath('why_not', fn ($w) => str_contains($w, 'Verificá'));
    }

    public function test_at_most_five_phones_per_account(): void
    {
        $staff = $this->staff();

        for ($i = 0; $i < AppStaff::MAX_KEYS; $i++) {
            [$secret, $key] = $this->keypair();
            $this->link($this->codeFor($staff), 'Tel '.$i, $secret, $key)->assertCreated();
        }

        $this->link($this->codeFor($staff))->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_a_linked_phone_asks_who_it_is_and_learns_when_staff_is_gone(): void
    {
        $staff = $this->staff();
        $this->link($this->codeFor($staff))->assertCreated();

        $this->signed('me')->assertOk()->assertJson(['name' => 'Moto', 'user' => $staff->name, 'staff' => true]);
        $this->assertNotNull(AppStaffKey::query()->sole()->last_used_at);

        $staff->revokePermissionTo(AppStaff::PERMISSION);
        app()['cache']->forget('spatie.permission.cache');
        $this->signed('me')->assertOk()->assertJson(['staff' => false]);
    }

    public function test_an_unknown_key_or_a_replayed_request_is_refused(): void
    {
        $this->signed('me')->assertUnauthorized();

        $this->link($this->codeFor($this->staff()))->assertCreated();
        $time = now()->getTimestampMs();
        $this->signed('me', $time)->assertOk();
        $this->signed('me', $time)->assertUnprocessable();
    }

    public function test_the_phone_unlinks_itself_and_staff_unlink_from_the_page(): void
    {
        $staff = $this->staff();
        $this->link($this->codeFor($staff))->assertCreated();

        $this->signed('unlink')->assertOk();
        $this->assertNotNull(AppStaffKey::query()->sole()->revoked_at);
        $this->signed('me')->assertUnauthorized();

        [$secret, $key] = $this->keypair();
        $this->link($this->codeFor($staff), 'Otro', $secret, $key)->assertCreated();
        $phone = AppStaffKey::query()->active()->sole();

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))->delete(route('app-link.destroy', $phone))->assertNotFound();
        $this->actingAs($staff)->delete(route('app-link.destroy', $phone))->assertRedirect(route('app-link.show'));
        $this->assertNotNull($phone->fresh()->revoked_at);
    }

    private function staff(): User
    {
        return tap(User::factory()->create(['email_verified_at' => now()]))->givePermissionTo(AppStaff::PERMISSION);
    }

    private function codeFor(User $user): string
    {
        $html = $this->actingAs($user)->post(route('app-link.store'))->assertOk()->assertHeader('Cache-Control')->getContent();
        preg_match('/data-staff-code>([A-Z0-9 ]+)</', (string) $html, $m);
        $this->app['auth']->forgetGuards();

        return str_replace(' ', '', $m[1]);
    }

    private function link(string $code, string $name = 'Moto', ?string $secret = null, ?string $key = null): TestResponse
    {
        $key ??= $this->staffKey;
        $time = now()->getTimestampMs();
        $message = AppCaseSignature::message('staff-link', $key, $time, [AppStaff::normalizeCode($code), $name]);

        return $this->postJson(route('api.v1.app-staff.link'), [
            'au' => $key, 't' => $time, 'code' => $code, 'name' => $name,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $secret ?? $this->secretKey)),
        ]);
    }

    private function signed(string $what, ?int $time = null): TestResponse
    {
        $time ??= now()->getTimestampMs();
        $message = AppCaseSignature::message('staff-'.$what, $this->staffKey, $time, []);

        return $this->postJson(route('api.v1.app-staff.'.$what), [
            'au' => $this->staffKey, 't' => $time,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $this->secretKey)),
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function keypair(): array
    {
        $pair = sodium_crypto_sign_keypair();

        return [sodium_crypto_sign_secretkey($pair), AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair))];
    }
}
