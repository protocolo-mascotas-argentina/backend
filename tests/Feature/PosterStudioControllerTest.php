<?php

namespace Tests\Feature;

use App\Enums\PosterTemplate;
use App\Http\Controllers\PosterStudioController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PosterImage;
use App\Models\User;
use App\Notifications\NewPosterGenerated;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(PosterStudioController::class)]
class PosterStudioControllerTest extends TestCase
{
    use DatabaseTransactions;
    use MocksRecaptcha;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->fakeRecaptcha();
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
    }

    public function test_landing_renders_for_guest(): void
    {
        auth()->logout();

        $response = $this->get(route('poster-studio.index'));

        $response->assertStatus(200);
        $response->assertViewIs('poster-studio.index');
        $response->assertSee(route('register'), false);
        $response->assertSee(route('autogestion'), false);
        $response->assertViewHas('templates', function ($templates) {
            return count($templates) === 3
                && collect($templates)->pluck('value')->all() === ['perdido', 'encontrado', 'avistado']
                && collect($templates)->every(fn ($t) => is_array($t['descriptionHints']) && count($t['descriptionHints']) >= 3);
        });
    }

    public function test_landing_shows_register_gate_and_hides_form_for_guest(): void
    {
        auth()->logout();

        $response = $this->get(route('poster-studio.index'));

        $response->assertStatus(200);
        $response->assertSee('para usuarios registrados');
        $response->assertSee(route('register'), false);
        $response->assertSee(route('login'), false);
        $response->assertDontSee('1. Tipo de cartel');
    }

    public function test_landing_encourages_registered_user_without_post_to_publish(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('poster-studio.index'));

        $response->assertStatus(200);
        $response->assertSee('1. Tipo de cartel');
        $response->assertSee('Publicar mi reporte');
        $response->assertSee(route('autogestion'), false);
    }

    public function test_landing_omits_publish_prompt_for_user_with_existing_post(): void
    {
        $user = User::factory()->create();
        LostPet::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('poster-studio.index'));

        $response->assertStatus(200);
        $response->assertSee('1. Tipo de cartel');
        $response->assertDontSee('Publicar mi reporte');
    }

    public function test_guest_cannot_generate_a_poster(): void
    {
        auth()->logout();

        $response = $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('photo.jpg', 800, 800)],
            'name' => 'Toby',
        ]);

        $response->assertUnauthorized();
        $this->assertSame(0, PosterImage::query()->count());
    }

    public function test_registered_user_can_generate_a_poster(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('photo.jpg', 800, 800)],
            'name' => 'Toby',
            'zone' => 'Palermo',
            'date' => '2026-05-10',
            'phone' => '11-1234-5678',
            'instagram' => '@toby.rescate',
            'reward' => '$50.000',
            'description' => 'Marrón con mancha blanca',
        ]);

        $response->assertCreated();
        $response->assertJsonStructure(['posters' => [['id', 'square_url', 'vertical_url', 'caption_text']]]);

        $poster = PosterImage::query()->latest('id')->first();
        $this->assertNotNull($poster);
        $this->assertSame($user->id, $poster->user_id);
        $this->assertSame(PosterTemplate::Lost, $poster->template);
        Storage::disk('public')->assertExists($poster->square_path);
        Storage::disk('public')->assertExists($poster->vertical_path);
    }

    public function test_generation_sends_telegram_notification_and_tracks_it(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => 'test-chat-id']);

        $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('photo.jpg', 800, 800)],
            'name' => 'Toby',
        ])->assertCreated();

        Notification::assertSentOnDemand(NewPosterGenerated::class);

        $poster = PosterImage::query()->latest('id')->first();
        $this->assertNotNull($poster?->notified_at);
    }

    public function test_generation_skips_notification_without_chat_id(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => null]);

        $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('photo.jpg', 800, 800)],
            'name' => 'Toby',
        ])->assertCreated();

        Notification::assertNothingSent();

        $poster = PosterImage::query()->latest('id')->first();
        $this->assertNull($poster?->notified_at);
    }

    public function test_authenticated_user_generation_persists_user_id(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Found->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 600, 600)],
            'zone' => 'Belgrano',
        ])->assertCreated();

        $poster = PosterImage::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($poster);
    }

    public function test_lost_template_requires_name(): void
    {
        $response = $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 600, 600)],
            'zone' => 'Palermo',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_found_template_allows_no_name(): void
    {
        $response = $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Found->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 600, 600)],
            'zone' => 'Belgrano',
        ]);

        $response->assertCreated();
    }

    public function test_generate_persists_province(): void
    {
        $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Found->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 600, 600)],
            'province' => 'Buenos Aires',
        ])->assertCreated();

        $this->assertSame('Buenos Aires', PosterImage::query()->latest('id')->first()?->payload['province']);
    }

    public function test_generate_rejects_invalid_province(): void
    {
        $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Found->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 600, 600)],
            'province' => 'Atlantis',
        ])->assertStatus(422)->assertJsonValidationErrors(['province']);
    }

    public function test_generate_persists_gender(): void
    {
        $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Found->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 600, 600)],
            'gender' => 'F',
        ])->assertCreated();

        $this->assertSame('F', PosterImage::query()->latest('id')->first()?->payload['gender']);
    }

    public function test_generate_persists_instagram_account(): void
    {
        $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Found->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 600, 600)],
            'instagram' => '@cuenta.prueba',
        ])->assertCreated();

        $this->assertSame('@cuenta.prueba', PosterImage::query()->latest('id')->first()?->payload['instagram']);
    }

    public function test_generate_persists_focus_coordinates(): void
    {
        $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Found->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 1200, 800)],
            'focus_x' => [0.72],
            'focus_y' => [0.34],
            'ai_score' => 8.4,
        ])->assertCreated();

        $payload = PosterImage::query()->latest('id')->first()?->payload;
        $this->assertSame(0.72, $payload['focus_x']);
        $this->assertSame(0.34, $payload['focus_y']);
        $this->assertSame(8.4, $payload['ai_score']);
    }

    public function test_generate_validates_template_and_photos(): void
    {
        $response = $this->postJson(route('poster-studio.generate'), [
            'template' => 'invalid',
            'g-recaptcha-response' => 'test-token',
            'photos' => [],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['template', 'photos']);
    }

    public function test_generate_rejects_more_than_three_photos(): void
    {
        $response = $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'name' => 'Toby',
            'photos' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
                UploadedFile::fake()->image('c.jpg'),
                UploadedFile::fake()->image('d.jpg'),
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['photos']);
    }

    public function test_generate_creates_one_poster_per_uploaded_photo(): void
    {
        $response = $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Found->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [
                UploadedFile::fake()->image('a.jpg', 900, 900),
                UploadedFile::fake()->image('b.jpg', 900, 900),
                UploadedFile::fake()->image('c.jpg', 900, 900),
            ],
            'focus_x' => [0.1, 0.5, 0.9],
            'focus_y' => [0.2, 0.5, 0.8],
        ]);

        $response->assertCreated();
        $response->assertJsonCount(3, 'posters');
        $this->assertSame(3, PosterImage::query()->count());

        $posters = PosterImage::query()->orderBy('id')->get();
        $submissionUuids = $posters->pluck('submission_uuid')->unique()->filter();
        $caseKeys = $posters->pluck('case_key')->unique()->filter();

        $this->assertCount(1, $submissionUuids);
        $this->assertCount(1, $caseKeys);

        foreach ($posters as $poster) {
            $this->assertNotNull($poster->original_photo_path);
            Storage::disk('public')->assertExists($poster->original_photo_path);
        }
    }

    public function test_generate_is_blocked_after_reaching_generation_limit(): void
    {
        $user = User::factory()->create();
        PosterImage::factory()->count(5)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 800, 800)],
            'name' => 'Toby',
        ]);

        $response->assertStatus(429);
        $response->assertJsonPath('limit_reached', true);
        $this->assertSame(5, PosterImage::query()->where('user_id', $user->id)->count());
    }

    public function test_multi_photo_submission_counts_as_a_single_use(): void
    {
        $user = User::factory()->create();
        PosterImage::factory()->count(3)->create([
            'user_id' => $user->id,
            'submission_uuid' => 'shared-uuid',
        ]);
        PosterImage::factory()->count(2)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 800, 800)],
            'name' => 'Toby',
        ]);

        $response->assertCreated();
    }

    public function test_limit_does_not_leak_across_users(): void
    {
        $other = User::factory()->create();
        PosterImage::factory()->count(5)->create(['user_id' => $other->id]);

        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 800, 800)],
            'name' => 'Toby',
        ])->assertCreated();
    }

    public function test_landing_flags_limit_reached_for_capped_user(): void
    {
        $user = User::factory()->create();
        PosterImage::factory()->count(5)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('poster-studio.index'));

        $response->assertStatus(200);
        $response->assertViewHas('limitReached', true);
        $response->assertViewHas('generationsUsed', 5);
    }

    public function test_generate_requires_captcha_response(): void
    {
        $response = $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Found->value,
            'photos' => [UploadedFile::fake()->image('a.jpg', 600, 600)],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['g-recaptcha-response']);
    }

    public function test_generate_accepts_valid_mmn_with_matching_name(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Toby',
        ]);

        $response = $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 800, 800)],
            'name' => 'Toby',
            'mmn' => $pet->id,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('posters.0.caption_text', fn (string $caption) => str_contains($caption, 'MMN '.$pet->id));
        $this->assertSame((string) $pet->id, (string) PosterImage::query()->latest('id')->first()?->payload['mmn']);
    }

    public function test_generate_rejects_unknown_mmn(): void
    {
        $response = $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 800, 800)],
            'name' => 'Toby',
            'mmn' => 999999,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['mmn']);
    }

    public function test_generate_rejects_mmn_when_name_does_not_match_pet_name(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Firulais',
        ]);

        $response = $this->postJson(route('poster-studio.generate'), [
            'template' => PosterTemplate::Lost->value,
            'g-recaptcha-response' => 'test-token',
            'photos' => [UploadedFile::fake()->image('a.jpg', 800, 800)],
            'name' => 'Toby',
            'mmn' => $pet->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['mmn']);
    }
}
