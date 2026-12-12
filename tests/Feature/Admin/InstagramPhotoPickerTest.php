<?php

namespace Tests\Feature\Admin;

use App\Enums\InstagramPostStatus;
use App\Http\Controllers\Admin\InstagramPublishingController;
use App\Http\Requests\Admin\PublishInstagramPostRequest;
use App\Jobs\PublishInstagramPostJob;
use App\Models\Contact;
use App\Models\InstagramPost;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Instagram\InstagramPetPublishing;
use App\Services\Instagram\InstagramPhotos;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(InstagramPublishingController::class)]
#[CoversClass(PublishInstagramPostRequest::class)]
#[CoversClass(InstagramPetPublishing::class)]
#[CoversClass(InstagramPhotos::class)]
class InstagramPhotoPickerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        config([
            'media-library.disk_name' => 'public',
            'services.instagram_publishing.account_id' => '1784',
            'services.instagram_publishing.access_token' => 'token-abc',
            'services.instagram_publishing.graph_url' => 'https://graph.facebook.com',
            'services.instagram_publishing.graph_version' => 'v24.0',
            'services.instagram_publishing.dry_run' => false,
        ]);
    }

    public function test_photo_sources_are_keyed_by_media(): void
    {
        $post = $this->lostPostWithPhotos(2);
        $ids = $post->petable->publicPetShots()->pluck('id')->all();

        $this->assertSame(['media-'.$ids[0], 'media-'.$ids[1]], array_keys(app(InstagramPhotos::class)->sources($post)));
    }

    public function test_select_keeps_the_order_and_drops_unknown_keys(): void
    {
        $photos = app(InstagramPhotos::class);
        $sources = ['media-1' => '/a.jpg', 'media-2' => '/b.jpg', 'media-3' => '/c.jpg'];

        $this->assertSame(['media-3' => '/c.jpg', 'media-1' => '/a.jpg'], $photos->select($sources, ['media-3', 'media-9', 'media-1', 'media-3']));
        $this->assertSame($sources, $photos->select($sources, null));
        $this->assertSame([], $photos->select($sources, ['media-9']));
    }

    public function test_preview_offers_the_picker_with_every_photo(): void
    {
        $post = $this->lostPostWithPhotos(3);
        $keys = array_keys(app(InstagramPhotos::class)->sources($post));

        $response = $this->actingAs($this->admin())
            ->get(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))
            ->assertOk()
            ->assertSee('data-instagram-photo-picker', false)
            ->assertSee('name="photos[]"', false)
            ->assertSeeText('Publicar en Instagram (3 fotos)');

        $response->assertSeeInOrder($keys, false);
    }

    public function test_confirming_records_the_chosen_photos_in_their_order(): void
    {
        Queue::fake();
        $post = $this->lostPostWithPhotos(3);
        [$first, $second, $third] = array_keys(app(InstagramPhotos::class)->sources($post));

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), [
                'reference' => $post->petable->reference(),
                'caption' => 'Texto',
                'photos' => [$third, $first],
            ])
            ->assertRedirect(route('admin.instagram.index'));

        $this->assertSame([$third, $first], InstagramPost::query()->sole()->photo_keys);
        Queue::assertPushed(PublishInstagramPostJob::class);
    }

    public function test_a_form_without_a_choice_publishes_every_photo(): void
    {
        Queue::fake();
        $post = $this->lostPostWithPhotos(2);

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => 'Texto']);

        $this->assertNull(InstagramPost::query()->sole()->photo_keys);
    }

    public function test_keys_that_name_no_photo_of_the_case_are_refused(): void
    {
        Queue::fake();
        $post = $this->lostPostWithPhotos(1);

        $this->actingAs($this->admin())
            ->from(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))
            ->post(route('admin.instagram.store'), [
                'reference' => $post->petable->reference(),
                'caption' => 'Texto',
                'photos' => ['media-999999', 'legacy'],
            ])
            ->assertSessionHasErrors(['caption' => 'Elegí al menos una foto para publicar.']);

        $this->assertSame(0, InstagramPost::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_an_empty_choice_or_too_many_photos_fail_validation(): void
    {
        $post = $this->lostPostWithPhotos(1);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => 'Texto', 'photos' => []])
            ->assertSessionHasErrors('photos');

        $this->actingAs($admin)
            ->post(route('admin.instagram.store'), [
                'reference' => $post->petable->reference(),
                'caption' => 'Texto',
                'photos' => array_map(fn (int $i): string => "media-{$i}", range(1, 11)),
            ])
            ->assertSessionHasErrors('photos');
    }

    public function test_the_order_and_removals_survive_a_validation_error(): void
    {
        $post = $this->lostPostWithPhotos(3);
        [$first, $second, $third] = array_keys(app(InstagramPhotos::class)->sources($post));
        $admin = $this->admin();
        $page = route('admin.instagram.index', ['referencia' => $post->petable->reference()]);

        $this->actingAs($admin)
            ->from($page)
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => '', 'photos' => [$third, $first]])
            ->assertRedirect($page);

        $this->actingAs($admin)
            ->get($page)
            ->assertSeeInOrder([$third, $first, $second], false)
            ->assertSeeText('Publicar en Instagram (2 fotos)');
    }

    public function test_the_job_publishes_only_the_chosen_photos_in_order(): void
    {
        Http::fake([
            'graph.facebook.com/v24.0/1784/media_publish' => Http::response(['id' => 'media-99']),
            'graph.facebook.com/v24.0/1784/media' => Http::sequence()
                ->push(['id' => 'child-1'])
                ->push(['id' => 'child-2'])
                ->push(['id' => 'carousel-1']),
            'graph.facebook.com/v24.0/child-*' => Http::response(['status_code' => 'FINISHED']),
            'graph.facebook.com/v24.0/carousel-1*' => Http::response(['status_code' => 'FINISHED']),
            'graph.facebook.com/v24.0/media-99*' => Http::response(['permalink' => 'https://www.instagram.com/p/abc/']),
        ]);
        $post = $this->lostPostWithPhotos(3);
        $photos = app(InstagramPhotos::class);
        [$first, $second, $third] = array_keys($photos->sources($post));
        $record = InstagramPost::factory()->pending()->create(['pet_id' => $post->petable_id, 'photo_keys' => [$third, $first]]);

        PublishInstagramPostJob::dispatchSync($record);

        $record->refresh();
        $this->assertSame(InstagramPostStatus::Published, $record->status);
        $this->assertSame(2, $record->photos);

        $expected = array_values($photos->prepare($post->petable, $photos->select($photos->sources($post), [$third, $first])));
        $sent = Http::recorded()
            ->map(fn (array $pair): Request => $pair[0])
            ->filter(fn (Request $request): bool => ($request['is_carousel_item'] ?? null) === 'true')
            ->map(fn (Request $request): string => $request['image_url'])
            ->values()
            ->all();

        $this->assertSame($expected, $sent);
    }

    public function test_keeping_one_photo_publishes_a_single_image(): void
    {
        Http::fake([
            'graph.facebook.com/v24.0/1784/media_publish' => Http::response(['id' => 'media-99']),
            'graph.facebook.com/v24.0/1784/media' => Http::response(['id' => 'container-7']),
            'graph.facebook.com/v24.0/container-7*' => Http::response(['status_code' => 'FINISHED']),
            'graph.facebook.com/v24.0/media-99*' => Http::response(['permalink' => 'https://www.instagram.com/p/abc/']),
        ]);
        $post = $this->lostPostWithPhotos(3);
        $second = array_keys(app(InstagramPhotos::class)->sources($post))[1];
        $record = InstagramPost::factory()->pending()->create(['pet_id' => $post->petable_id, 'photo_keys' => [$second]]);

        PublishInstagramPostJob::dispatchSync($record);

        $this->assertSame(1, $record->fresh()->photos);
        Http::assertNotSent(fn (Request $request): bool => ($request['media_type'] ?? null) === 'CAROUSEL');
    }

    public function test_the_job_fails_when_the_chosen_photos_are_gone(): void
    {
        Http::fake();
        $post = $this->lostPostWithPhotos(2);
        [$first] = array_keys(app(InstagramPhotos::class)->sources($post));
        $record = InstagramPost::factory()->pending()->create(['pet_id' => $post->petable_id, 'photo_keys' => [$first]]);

        $post->petable->publicPetShots()->first()->delete();
        PublishInstagramPostJob::dispatchSync($record);

        $record->refresh();
        $this->assertSame(InstagramPostStatus::Failed, $record->status);
        $this->assertSame('Las fotos elegidas ya no están disponibles.', $record->error);
        Http::assertNothingSent();
    }

    public function test_the_preview_page_frames_nothing_itself(): void
    {
        $post = $this->lostPostWithPhotos(3);

        $this->actingAs($this->admin())
            ->get(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))
            ->assertOk()
            ->assertSeeText('Preparando');

        $this->assertSame([], Storage::disk('public')->files('instagram/'.$post->petable_id));
    }

    public function test_the_page_frames_each_photo_on_request_and_reuses_it(): void
    {
        $post = $this->lostPostWithPhotos(2);
        $key = array_keys(app(InstagramPhotos::class)->sources($post))[0];
        $admin = $this->admin();
        $query = ['referencia' => $post->petable->reference(), 'key' => $key];

        $url = $this->actingAs($admin)->getJson(route('admin.instagram.photo', $query))->assertOk()->json('url');

        $this->assertStringContainsString('/storage/instagram/'.$post->petable_id.'/'.$key.'-', $url);
        $this->assertCount(1, Storage::disk('public')->files('instagram/'.$post->petable_id));
        $this->assertSame($url, $this->actingAs($admin)->getJson(route('admin.instagram.photo', $query))->json('url'));
        $this->assertCount(1, Storage::disk('public')->files('instagram/'.$post->petable_id));

        $this->actingAs($admin)
            ->get(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))
            ->assertViewHas('photoItems', fn (array $items): bool => $items['kept'][0]['url'] === $url && $items['kept'][1]['url'] === null);
    }

    public function test_a_key_that_names_no_photo_of_the_case_is_not_framed(): void
    {
        $post = $this->lostPostWithPhotos(1);

        $this->actingAs($this->admin())
            ->getJson(route('admin.instagram.photo', ['referencia' => $post->petable->reference(), 'key' => 'media-999999']))
            ->assertNotFound();

        $this->actingAs(User::factory()->create())
            ->getJson(route('admin.instagram.photo', ['referencia' => $post->petable->reference(), 'key' => 'media-1']))
            ->assertForbidden();
    }

    public function test_frames_of_photos_no_longer_offered_are_pruned(): void
    {
        $post = $this->lostPostWithPhotos(2);
        $photos = app(InstagramPhotos::class);
        $photos->prepare($post->petable, $photos->sources($post));
        $this->assertCount(2, Storage::disk('public')->files('instagram/'.$post->petable_id));

        $post->petable->publicPetShots()->first()->delete();
        $this->actingAs($this->admin())->get(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))->assertOk();

        $this->assertCount(1, Storage::disk('public')->files('instagram/'.$post->petable_id));
    }

    private function lostPostWithPhotos(int $count): LostPet
    {
        $pet = Pet::factory()->create(['name' => 'Toby', 'species' => Species::DOG->value, 'gender' => 'M', 'description' => '']);

        foreach (range(1, $count) as $i) {
            $image = imagecreatetruecolor(400, 300);
            imagefill($image, 0, 0, imagecolorallocate($image, 40 * $i, 120, 200 - 30 * $i));
            ob_start();
            imagejpeg($image, null, 85);
            $jpeg = (string) ob_get_clean();

            $pet->addMediaFromString($jpeg)->usingFileName("photo-{$i}.jpg")->toMediaCollection('photos');
        }

        return LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => Contact::factory()->create()->id,
            'location_id' => Location::factory()->create(['zone' => 'Villa Luzuriaga', 'city' => 'La Matanza', 'state' => 'Buenos Aires'])->id,
            'status' => PostStatus::ACTIVE->value,
        ])->fresh();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        return $user;
    }
}
