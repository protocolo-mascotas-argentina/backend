<?php

namespace Tests\Feature\Admin;

use App\Enums\InstagramPostStatus;
use App\Http\Controllers\Admin\InstagramPublishingController;
use App\Jobs\PublishInstagramPostJob;
use App\Models\Contact;
use App\Models\InstagramPost;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Instagram\InstagramPetPublishing;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(InstagramPublishingController::class)]
#[CoversClass(PublishInstagramPostJob::class)]
#[CoversClass(InstagramPetPublishing::class)]
class InstagramPublishingControllerTest extends TestCase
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
        ]);
    }

    public function test_only_system_staff_reach_the_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.instagram.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.instagram.store'), ['reference' => 'MMN 1', 'caption' => 'x'])
            ->assertForbidden();
    }

    public function test_preview_shows_the_suggested_caption_and_framed_photos(): void
    {
        $post = $this->lostPostWithPhoto();

        $this->actingAs($this->admin())
            ->get(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))
            ->assertOk()
            ->assertSee('Buscamos a Toby.')
            ->assertViewHas('photoItems', fn (array $items): bool => $items['kept'][0]['url'] === null && $items['kept'][0]['thumbnail'] !== '')
            ->assertSeeText('Publicar en Instagram (1 foto)')
            ->assertDontSee('Publicar igual');
    }

    public function test_unknown_reference_says_so(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.instagram.index', ['referencia' => 'MMN 999999']))
            ->assertOk()
            ->assertSee('No encontramos un aviso');
    }

    public function test_a_case_without_public_photos_cannot_be_published(): void
    {
        $post = $this->lostPost();

        $this->actingAs($this->admin())
            ->get(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))
            ->assertOk()
            ->assertSee('no tiene ninguna foto pública')
            ->assertDontSee('Texto de la publicación');
    }

    public function test_confirming_queues_the_edited_caption_and_records_who_sent_it(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $post = $this->lostPostWithPhoto();

        $this->actingAs($admin)
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => '  Texto editado a mano.  '])
            ->assertRedirect(route('admin.instagram.index'))
            ->assertSessionHas('success');

        $record = InstagramPost::query()->sole();
        $this->assertSame(InstagramPostStatus::Pending, $record->status);
        $this->assertSame('Texto editado a mano.', $record->caption);
        $this->assertSame($admin->id, $record->user_id);
        $this->assertFalse($record->forced);

        Queue::assertPushed(PublishInstagramPostJob::class, fn (PublishInstagramPostJob $job): bool => $job->instagramPost->is($record));
    }

    public function test_contact_handle_is_prefilled_only_with_the_familys_consent(): void
    {
        $public = $this->lostPostWithPhoto(['instagram_mention_consented_at' => now()], 'familia.publica');
        $hidden = $this->lostPostWithPhoto(['privacy_level' => 1], 'familia.oculta');

        $this->actingAs($this->admin())
            ->get(route('admin.instagram.index', ['referencia' => $public->petable->reference()]))
            ->assertSee('value="familia.publica"', false);

        $this->actingAs($this->admin())
            ->get(route('admin.instagram.index', ['referencia' => $hidden->petable->reference()]))
            ->assertDontSee('familia.oculta');
    }

    public function test_tagging_and_inviting_are_recorded_with_the_attempt(): void
    {
        Queue::fake();
        $post = $this->lostPostWithPhoto();

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), [
                'reference' => $post->petable->reference(),
                'caption' => 'Texto',
                'instagram_handle' => '@Familia.Toby',
                'tag_on_photo' => '1',
                'invite_collaborator' => '1',
            ])
            ->assertSessionHasNoErrors();

        $record = InstagramPost::query()->sole();
        $this->assertSame('Familia.Toby', $record->photo_tag);
        $this->assertSame('Familia.Toby', $record->collaborator);
    }

    public function test_a_handle_typed_without_ticking_anything_is_ignored(): void
    {
        Queue::fake();
        $post = $this->lostPostWithPhoto();

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => 'Texto', 'instagram_handle' => 'alguien'])
            ->assertSessionHasNoErrors();

        $record = InstagramPost::query()->sole();
        $this->assertNull($record->photo_tag);
        $this->assertNull($record->collaborator);
    }

    public function test_tagging_needs_a_handle(): void
    {
        $post = $this->lostPostWithPhoto();

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => 'Texto', 'invite_collaborator' => '1'])
            ->assertSessionHasErrors(['instagram_handle' => 'Indicá la cuenta de Instagram para etiquetarla o invitarla.']);
    }

    public function test_an_already_published_case_is_refused_unless_forced(): void
    {
        Queue::fake();
        $post = $this->lostPostWithPhoto();
        InstagramPost::factory()->create(['pet_id' => $post->petable->id]);

        $this->actingAs($this->admin())
            ->get(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))
            ->assertSee('Este caso ya se publicó en Instagram')
            ->assertSee('Publicar igual');

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => 'Otra vez'])
            ->assertSessionHasErrors('caption');

        $this->assertSame(1, InstagramPost::query()->count());
        Queue::assertNothingPushed();

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => 'Otra vez', 'force' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(InstagramPost::query()->latest('id')->first()->forced);
        Queue::assertPushed(PublishInstagramPostJob::class);
    }

    public function test_a_queued_attempt_also_blocks_a_second_click(): void
    {
        Queue::fake();
        $post = $this->lostPostWithPhoto();
        InstagramPost::factory()->pending()->create(['pet_id' => $post->petable->id]);

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => 'Doble clic'])
            ->assertSessionHasErrors(['caption' => 'Ya hay una publicación de este caso en cola.']);
    }

    public function test_caption_is_required_and_capped(): void
    {
        $post = $this->lostPostWithPhoto();

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => str_repeat('a', 2201)])
            ->assertSessionHasErrors('caption');

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => ''])
            ->assertSessionHasErrors('caption');
    }

    public function test_the_job_publishes_and_keeps_the_link(): void
    {
        Http::fake([
            'graph.facebook.com/v24.0/1784/media_publish' => Http::response(['id' => 'media-99']),
            'graph.facebook.com/v24.0/1784/media' => Http::response(['id' => 'container-7']),
            'graph.facebook.com/v24.0/container-7*' => Http::response(['status_code' => 'FINISHED']),
            'graph.facebook.com/v24.0/media-99*' => Http::response(['permalink' => 'https://www.instagram.com/p/abc/']),
        ]);
        $post = $this->lostPostWithPhoto();
        $record = InstagramPost::factory()->pending()->create(['pet_id' => $post->petable->id, 'caption' => 'Texto final']);

        PublishInstagramPostJob::dispatchSync($record);

        $record->refresh();
        $this->assertSame(InstagramPostStatus::Published, $record->status);
        $this->assertSame('https://www.instagram.com/p/abc/', $record->permalink);
        $this->assertNotNull($record->published_at);
        Http::assertSent(fn ($request): bool => ($request['caption'] ?? null) === 'Texto final');

        $this->actingAs($this->admin())
            ->get(route('admin.instagram.index'))
            ->assertSee('https://www.instagram.com/p/abc/', false)
            ->assertSee('Publicado');
    }

    public function test_dry_run_records_everything_without_calling_meta(): void
    {
        Http::fake();
        config([
            'services.instagram_publishing.dry_run' => true,
            'services.instagram_publishing.account_id' => null,
            'services.instagram_publishing.access_token' => null,
        ]);
        $post = $this->lostPostWithPhoto();

        $this->actingAs($this->admin())
            ->get(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))
            ->assertSee('Modo de prueba')
            ->assertSee('Texto de la publicación');

        $this->actingAs($this->admin())
            ->post(route('admin.instagram.store'), ['reference' => $post->petable->reference(), 'caption' => 'Prueba local'])
            ->assertSessionHasNoErrors();

        $record = InstagramPost::query()->sole();
        $this->assertSame(InstagramPostStatus::Published, $record->status);
        $this->assertStringStartsWith('dry-run-', (string) $record->media_id);
        $this->assertNull($record->permalink);
        Http::assertNothingSent();
    }

    public function test_the_job_never_publishes_a_row_twice(): void
    {
        Http::fake();
        $post = $this->lostPostWithPhoto();
        $record = InstagramPost::factory()->create(['pet_id' => $post->petable->id]);

        PublishInstagramPostJob::dispatchSync($record);

        Http::assertNothingSent();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        return $user;
    }

    /**
     * @param  array<string, mixed>  $postAttributes
     */
    private function lostPost(array $postAttributes = [], ?string $instagram = null): LostPet
    {
        $pet = Pet::factory()->create([
            'name' => 'Toby',
            'species' => Species::DOG->value,
            'gender' => 'M',
            'description' => '',
        ]);

        return LostPet::factory()->create($postAttributes + [
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => Contact::factory()->create(['instagram' => $instagram])->id,
            'location_id' => Location::factory(),
            'status' => PostStatus::ACTIVE->value,
        ])->fresh();
    }

    /**
     * @param  array<string, mixed>  $postAttributes
     */
    private function lostPostWithPhoto(array $postAttributes = [], ?string $instagram = null): LostPet
    {
        $post = $this->lostPost($postAttributes, $instagram);

        $image = imagecreatetruecolor(400, 300);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 120, 40));
        ob_start();
        imagejpeg($image, null, 85);
        $jpeg = (string) ob_get_clean();

        $post->petable->addMediaFromString($jpeg)->usingFileName('photo-'.uniqid().'.jpg')->toMediaCollection('photos');

        return $post->fresh();
    }
}
