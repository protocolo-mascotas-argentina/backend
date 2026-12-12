<?php

namespace Tests\Feature;

use App\Enums\MediaCategory;
use App\Enums\PhotoLookupStatus;
use App\Http\Controllers\API\V1\ExtensionPhotoLookupController;
use App\Http\Controllers\ExtensionConnectController;
use App\Jobs\RunPhotoLookupJob;
use App\Models\ExchangePartner;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PhotoLookup;
use App\Models\User;
use App\Services\Media\MediaClassification;
use App\Services\PhotoLookup\ExtensionTokens;
use App\Services\PhotoLookup\PhotoLookupResultCards;
use App\Services\PhotoLookup\StartPhotoLookup;
use App\Settings\AiCreditSettings;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ExtensionConnectController::class)]
#[CoversClass(ExtensionPhotoLookupController::class)]
#[CoversClass(ExtensionTokens::class)]
#[CoversClass(PhotoLookupResultCards::class)]
#[CoversClass(StartPhotoLookup::class)]
class ExtensionPhotoLookupTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'biz.photo_similarity.enabled' => true,
            'biz.photo_lookup.monthly_limit' => 2,
            'biz.photo_lookup.max_images' => 3,
        ]);

        $settings = app(AiCreditSettings::class);
        $settings->enforced = false;
        $settings->save();

        Storage::fake(PhotoLookup::DISK);
        Permission::findOrCreate('system');
    }

    public function test_a_guest_is_sent_to_log_in_before_connecting(): void
    {
        $this->get(route('extension.connect'))->assertRedirect(route('login'));
        $this->post(route('extension.connect.store'))->assertRedirect(route('login'));
    }

    public function test_connecting_hands_a_photo_search_token_to_the_page_without_caching_it(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('extension.connect'))
            ->assertOk()
            ->assertSee('Conectar este navegador');

        $response = $this->actingAs($user)->post(route('extension.connect.store'))
            ->assertOk()
            ->assertSee('name="misionmascota-extension-token"', false);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $token = $user->tokens()->sole();
        $this->assertSame(ExtensionTokens::NAME, $token->name);
        $this->assertSame([ExtensionTokens::ABILITY], $token->abilities);
        $this->assertNotNull($token->expires_at);

        preg_match('/name="misionmascota-extension-token" content="([^"]+)"/', (string) $response->getContent(), $matches);
        $this->app['auth']->forgetGuards();

        $this->withToken($matches[1])
            ->getJson(route('api.extension.account'))
            ->assertOk()
            ->assertJsonPath('name', $user->name)
            ->assertJsonPath('remaining', 2);
    }

    public function test_a_connected_browser_can_be_disconnected_from_the_site_only_by_its_owner(): void
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();
        app(ExtensionTokens::class)->issue($user);
        $tokenId = $user->tokens()->sole()->id;

        $this->actingAs($user)->get(route('extension.connect'))->assertSee('Navegadores conectados');

        $this->actingAs($stranger)->delete(route('extension.connect.destroy', $tokenId))->assertRedirect(route('extension.connect'));
        $this->assertSame(1, $user->tokens()->count());

        $this->actingAs($user)->delete(route('extension.connect.destroy', $tokenId))->assertRedirect(route('extension.connect'));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_the_api_refuses_missing_and_foreign_tokens(): void
    {
        $this->getJson(route('api.extension.account'))->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['something-else']);
        $this->getJson(route('api.extension.account'))->assertForbidden();

        $this->app['auth']->forgetGuards();
        $partnerToken = ExchangePartner::factory()->create()->createToken('meidam', [ExtensionTokens::ABILITY])->plainTextToken;
        $this->withToken($partnerToken)->getJson(route('api.extension.account'))->assertStatus(401);
    }

    public function test_the_extension_starts_a_search_without_knowing_the_sex(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $response = $this->postJson(route('api.extension.photo-lookups.store'), [
            'species' => 'D',
            'images' => [UploadedFile::fake()->image('facebook.jpg', 60, 40)],
        ])->assertStatus(202);

        $lookup = PhotoLookup::query()->sole();
        $response->assertJsonPath('id', $lookup->id)
            ->assertJsonPath('status', PhotoLookupStatus::Queued->value)
            ->assertJsonPath('finished', false)
            ->assertJsonPath('page_url', route('photo-lookup.show', $lookup));

        $this->assertSame($user->id, $lookup->user_id);
        $this->assertSame(Gender::UNDETERMINED, $lookup->gender);
        Storage::disk(PhotoLookup::DISK)->assertExists($lookup->images[0]);
        Queue::assertPushed(RunPhotoLookupJob::class, fn (RunPhotoLookupJob $job): bool => $job->lookup->is($lookup));
        $this->assertDatabaseHas('activity_log', ['subject_id' => $lookup->id, 'description' => 'hizo una búsqueda por foto']);
    }

    public function test_the_extension_keeps_the_post_the_photo_came_from(): void
    {
        Queue::fake();
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.photo-lookups.store'), [
            ...$this->payload(),
            'source_url' => 'https://www.facebook.com/groups/perros/posts/987/',
        ])->assertStatus(202);

        $this->assertSame('https://www.facebook.com/groups/perros/posts/987/', PhotoLookup::query()->sole()->source_url);
    }

    public function test_the_source_must_be_a_web_link(): void
    {
        Queue::fake();
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        foreach (['javascript:alert(1)', 'file:///etc/passwd', 'https://example.org/'.str_repeat('a', 1100)] as $source) {
            $this->postJson(route('api.extension.photo-lookups.store'), [...$this->payload(), 'source_url' => $source])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('source_url');
        }

        $this->assertSame(0, PhotoLookup::query()->count());
    }

    public function test_the_search_needs_a_species_and_a_photo(): void
    {
        Queue::fake();
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.photo-lookups.store'), ['gender' => 'X'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['species', 'gender', 'images']);

        Queue::assertNothingPushed();
    }

    public function test_an_unverified_account_cannot_search_from_the_extension(): void
    {
        Queue::fake();
        Sanctum::actingAs(User::factory()->unverified()->create(), [ExtensionTokens::ABILITY]);

        $this->getJson(route('api.extension.account'))->assertOk()->assertJsonPath('verified', false);

        $this->postJson(route('api.extension.photo-lookups.store'), $this->payload())
            ->assertForbidden()
            ->assertJsonPath('message', 'Confirmá tu email en Misión Mascota para buscar por foto.');

        $this->assertSame(0, PhotoLookup::query()->count());
    }

    public function test_with_its_free_credits_spent_the_extension_falls_back_to_the_monthly_allowance(): void
    {
        config(['biz.extension.daily_free_credits' => 0]);
        Queue::fake();
        $user = User::factory()->create();
        PhotoLookup::factory()->for($user)->completed()->count(2)->create();
        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.photo-lookups.store'), $this->payload())
            ->assertStatus(429)
            ->assertJsonPath('reason', 'limit_reached')
            ->assertJsonPath('url', route('photo-lookup.create'));

        Queue::assertNothingPushed();
    }

    public function test_an_unreadable_photo_does_not_leave_a_search_behind(): void
    {
        Queue::fake();
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.photo-lookups.store'), [
            'species' => 'C',
            'images' => [UploadedFile::fake()->createWithContent('broken.jpg', 'not an image')->mimeType('image/jpeg')],
        ])->assertUnprocessable();

        $this->assertSame(0, PhotoLookup::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_the_search_is_refused_while_the_feature_is_off(): void
    {
        config(['biz.photo_similarity.enabled' => false]);
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.photo-lookups.store'), $this->payload())->assertNotFound();
    }

    public function test_finished_results_show_only_active_posts_with_report_links(): void
    {
        $user = User::factory()->create();
        $active = LostPet::factory()->create();
        $closed = LostPet::factory()->create(['status' => PostStatus::REUNITED->value]);

        $lookup = PhotoLookup::factory()->for($user)->completed([
            ['kind' => 'lost', 'post_id' => $active->id, 'pet_id' => $active->petable_id, 'score' => 0.95],
            ['kind' => 'lost', 'post_id' => $closed->id, 'pet_id' => $closed->petable_id, 'score' => 0.9],
        ])->create();

        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $this->getJson(route('api.extension.photo-lookups.show', $lookup))
            ->assertOk()
            ->assertJsonPath('finished', true)
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.url', route('pet.profile', $active->petable))
            ->assertJsonPath('results.0.kind_label', 'Perdida')
            ->assertJsonPath('report_urls.lost', route('photo-lookup.handoff', [$lookup, 'perdido']));
    }

    public function test_results_carry_the_larger_photo_only_once_it_exists(): void
    {
        $user = User::factory()->create();
        $ready = LostPet::factory()->create();
        $pending = LostPet::factory()->create();
        $this->attachPhoto($ready->petable)->markAsConversionGenerated('optimized');
        $this->attachPhoto($pending->petable)->markAsConversionNotGenerated('optimized');

        $lookup = PhotoLookup::factory()->for($user)->completed([
            ['kind' => 'lost', 'post_id' => $ready->id, 'pet_id' => $ready->petable_id, 'score' => 0.95],
            ['kind' => 'lost', 'post_id' => $pending->id, 'pet_id' => $pending->petable_id, 'score' => 0.9],
        ])->create();

        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $response = $this->getJson(route('api.extension.photo-lookups.show', $lookup))->assertOk();

        $this->assertStringContainsString('optimized', (string) $response->json('results.0.photo'));
        $this->assertNull($response->json('results.1.photo'));
    }

    public function test_a_search_of_someone_else_is_not_found(): void
    {
        $lookup = PhotoLookup::factory()->for(User::factory()->create())->completed()->create();

        $staff = User::factory()->create();
        $staff->givePermissionTo('system');
        Sanctum::actingAs($staff, [ExtensionTokens::ABILITY]);

        $this->getJson(route('api.extension.photo-lookups.show', $lookup))->assertNotFound();
    }

    public function test_disconnecting_from_the_extension_deletes_its_token(): void
    {
        $user = User::factory()->create();
        $plain = app(ExtensionTokens::class)->issue($user);

        $this->withToken($plain)->deleteJson(route('api.extension.disconnect'))->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'species' => 'D',
            'gender' => 'F',
            'images' => [UploadedFile::fake()->image('pet.jpg', 40, 40)],
        ];
    }

    private function attachPhoto(Pet $pet): Media
    {
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        imagejpeg($image);
        $jpeg = (string) ob_get_clean();

        $media = $pet->addMediaFromString($jpeg)
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->withCustomProperties([
                MediaClassification::KEY_CATEGORY => MediaCategory::PetPhoto->value,
                MediaClassification::KEY_VISIBILITY => 1,
            ])
            ->toMediaCollection('photos');

        $pet->unsetRelation('media');

        return $media;
    }
}
