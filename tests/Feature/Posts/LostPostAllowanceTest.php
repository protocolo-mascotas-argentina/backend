<?php

namespace Tests\Feature\Posts;

use App\Http\Controllers\Admin\UserFreePostAllowanceController;
use App\Http\Requests\HasFreePostRules;
use App\Models\Breed;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Posts\FreeLostPostPolicy;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(FreeLostPostPolicy::class)]
#[CoversClass(UserFreePostAllowanceController::class)]
#[CoversClass(HasFreePostRules::class)]
class LostPostAllowanceTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeRecaptcha();
        Storage::fake('public');
        Queue::fake();
    }

    /**
     * @return array<string, mixed>
     */
    private function lostDogPayload(): array
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);

        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Labrador',
            'enabled' => true,
        ]);

        $photos = [];
        foreach (range(1, (int) config('biz.form_photos.min')) as $ignored) {
            $photo = 'photo_'.md5(uniqid((string) mt_rand(), true)).'.jpg';
            Storage::disk('public')->put('uploads/'.$eventId.'/'.$photo, 'fake-image-'.$photo);
            $photos[] = $photo;
        }

        return [
            'event_id' => $eventId,
            'contact_name' => 'Juan Perez',
            'contact_phone' => '1234567890',
            'contact_phone_confirmation' => '1234567890',
            'contact_email' => 'juan@example.com',
            'contact_email_confirmation' => 'juan@example.com',
            'day' => (int) date('d'),
            'month' => (int) date('n'),
            'year' => (int) date('Y'),
            'pet_name' => 'Bobby',
            'pet_gender' => 'M',
            'pet_breed_id' => $breed->id,
            'pet_age_estimate' => 'A',
            'pet_coat_length' => '1',
            'pet_coat_color_1' => '#000000',
            'storytelling' => 'Se escapó del patio cuando entró el repartidor y salió corriendo hacia la avenida.',
            'collar' => 'N',
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'location_zone' => 'Centro',
            'location_street' => 'Calle 50',
            'location_number' => 123,
            'location_postal_code' => '1900',
            'uploaded_photos' => $photos,
            'g-recaptcha-response' => 'test-token',
        ];
    }

    public function test_a_registered_family_may_publish_its_first_case(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('lost-dogs.store'), $this->lostDogPayload());

        $response->assertOk();
        $response->assertJson(['status' => 'OK']);
    }

    public function test_a_guest_is_sent_to_log_in_before_publishing(): void
    {
        $response = $this->post(route('lost-dogs.store'), $this->lostDogPayload());

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_an_unverified_account_is_sent_to_verify_before_publishing(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->post(route('lost-dogs.store'), $this->lostDogPayload());

        $response->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_an_account_gets_only_one_case_for_life(): void
    {
        $user = User::factory()->create();
        LostPet::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->post(route('lost-dogs.store'), $this->lostDogPayload());

        $response->assertStatus(302);
        $response->assertSessionHasErrors('free_post_allowance');
        $this->assertStringContainsString('WhatsApp', session('errors')->first('free_post_allowance'));
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_any_earlier_lost_post_counts_against_the_allowance(): void
    {
        $user = User::factory()->create();
        LostPet::factory()->create(['user_id' => $user->id, 'published_at' => now()->subYear()]);

        $this->assertFalse(app(FreeLostPostPolicy::class)->allows($user));
    }

    public function test_an_account_without_allowance_left_is_told_before_filling_the_form(): void
    {
        $user = User::factory()->create();
        LostPet::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('lost-dogs.create'))
            ->assertOk()
            ->assertViewIs('forms.lost.allowance-exhausted')
            ->assertSee('Ya publicaste un caso con tu cuenta');

        $this->actingAs($user)
            ->get(route('lost-cats.create'))
            ->assertOk()
            ->assertViewIs('forms.lost.allowance-exhausted');
    }

    public function test_an_account_with_allowance_gets_the_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('lost-dogs.create'))
            ->assertOk()
            ->assertViewIs('forms.lost.dogs.form');
    }

    public function test_support_may_widen_the_allowance_of_an_account(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo(Permission::findOrCreate('grant waiver'));

        $family = User::factory()->create();
        LostPet::factory()->create(['user_id' => $family->id]);

        $policy = app(FreeLostPostPolicy::class);
        $this->assertFalse($policy->allows($family->fresh()));

        $this->actingAs($admin)
            ->patch(route('admin.users.free-post-allowance.update', $family), ['allowance' => 2])
            ->assertRedirect();

        $this->assertTrue($policy->allows($family->fresh()));
    }
}
