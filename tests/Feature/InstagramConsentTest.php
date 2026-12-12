<?php

namespace Tests\Feature;

use App\Enums\InstagramPostStatus;
use App\Http\Controllers\InstagramConsentController;
use App\Http\Requests\UpdateInstagramConsentRequest;
use App\Models\Contact;
use App\Models\InstagramPost;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Instagram\InstagramPetPublishing;
use App\Traits\HasInstagramConsent;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use App\Utils\Enums\Species;
use App\View\Components\Pet\V2\OwnerTools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\TestCase;

#[CoversClass(InstagramConsentController::class)]
#[CoversClass(UpdateInstagramConsentRequest::class)]
#[CoversClass(HasInstagramConsent::class)]
#[CoversClass(OwnerTools::class)]
#[CoversClass(InstagramPetPublishing::class)]
class InstagramConsentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        config([
            'media-library.disk_name' => 'public',
            'services.instagram_publishing.dry_run' => true,
        ]);
    }

    public function test_a_post_is_allowed_by_default_and_the_mention_is_not(): void
    {
        $post = $this->lostPost();

        $this->assertTrue($post->allowsInstagram());
        $this->assertFalse($post->allowsInstagramMention());
    }

    public function test_the_holder_can_opt_out(): void
    {
        $post = $this->lostPost();

        $this->actingAs($post->user)
            ->post(route('pet.instagram-consent.update', $post->petable), ['allowed' => 0])
            ->assertRedirect()
            ->assertSessionHas('instagram_consent');

        $post->refresh();
        $this->assertNotNull($post->instagram_opted_out_at);
        $this->assertFalse($post->allowsInstagram());
        $this->assertDatabaseHas('activity_log', ['description' => 'pidió no publicar el caso en Instagram', 'subject_id' => $post->id]);
    }

    public function test_the_holder_can_allow_the_mention_and_opting_out_withdraws_it(): void
    {
        $post = $this->lostPost();

        $this->actingAs($post->user)->post(route('pet.instagram-consent.update', $post->petable), ['allowed' => 1, 'mention' => 1]);
        $this->assertTrue($post->refresh()->allowsInstagramMention());

        $this->actingAs($post->user)->post(route('pet.instagram-consent.update', $post->petable), ['allowed' => 0, 'mention' => 1]);
        $post->refresh();
        $this->assertNull($post->instagram_mention_consented_at);
        $this->assertFalse($post->allowsInstagramMention());
    }

    public function test_a_stranger_cannot_decide(): void
    {
        $post = $this->lostPost();

        $this->actingAs(User::factory()->create())
            ->post(route('pet.instagram-consent.update', $post->petable), ['allowed' => 0])
            ->assertForbidden();

        $this->post(route('pet.instagram-consent.update', $post->petable), ['allowed' => 0])->assertForbidden();
        $this->assertNull($post->refresh()->instagram_opted_out_at);
    }

    public function test_an_imported_post_offers_no_choice_and_never_goes_out(): void
    {
        $post = $this->lostPost(['source' => Source::Instagram->value]);

        $this->actingAs($post->user)
            ->post(route('pet.instagram-consent.update', $post->petable), ['allowed' => 1])
            ->assertForbidden();

        $this->assertFalse($post->allowsInstagram());
        $this->assertContains('Es un aviso importado: no tenemos derecho a difundirlo.', app(InstagramPetPublishing::class)->blockers($post));
    }

    public function test_the_case_page_shows_the_choice_to_the_holder_only(): void
    {
        $post = $this->lostPost([], 'familia.toby');

        $this->actingAs($post->user)
            ->get(route('pet.profile', $post->petable))
            ->assertOk()
            ->assertSee('data-instagram-consent', false)
            ->assertSee('Difundir también el caso en el Instagram de Misión Mascota')
            ->assertSee('@familia.toby');

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $post->petable))
            ->assertOk()
            ->assertDontSee('data-instagram-consent', false);
    }

    public function test_an_opted_out_case_cannot_be_published(): void
    {
        $post = $this->lostPost(['instagram_opted_out_at' => now()]);
        $this->attachPhoto($post->petable);

        $this->assertContains('La familia pidió no publicar el caso en Instagram.', app(InstagramPetPublishing::class)->blockers($post));

        $this->expectException(RuntimeException::class);
        app(InstagramPetPublishing::class)->queue($post, 'Texto', null, force: true);
    }

    public function test_a_queued_post_does_not_go_out_if_the_family_opts_out_meanwhile(): void
    {
        $post = $this->lostPost();
        $this->attachPhoto($post->petable);
        $record = InstagramPost::factory()->pending()->create(['pet_id' => $post->petable_id]);

        $post->update(['instagram_opted_out_at' => now()]);
        app(InstagramPetPublishing::class)->publish($record);

        $record->refresh();
        $this->assertSame(InstagramPostStatus::Failed, $record->status);
        $this->assertStringContainsString('La familia pidió no publicar', (string) $record->error);
    }

    public function test_the_familys_account_is_tagged_only_with_their_consent(): void
    {
        $post = $this->lostPost([], 'familia.toby');
        $this->attachPhoto($post->petable);
        $publishing = app(InstagramPetPublishing::class);

        try {
            $publishing->queue($post, 'Texto', null, photoTag: '@familia.toby');
            $this->fail('Tagging the family without consent should be refused.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('no autorizó', $exception->getMessage());
        }

        $record = $publishing->queue($post, 'Texto', null, collaborator: 'refugio.amigo');
        $this->assertSame('refugio.amigo', $record->collaborator);

        $post->update(['instagram_mention_consented_at' => now()]);
        $record = $publishing->queue($post->fresh(), 'Texto', null, force: true, photoTag: 'familia.toby');
        $this->assertSame('familia.toby', $record->photo_tag);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function lostPost(array $attributes = [], ?string $instagram = null): LostPet
    {
        $pet = Pet::factory()->create(['name' => 'Toby', 'species' => Species::DOG->value, 'gender' => 'M', 'description' => '']);
        $user = User::factory()->create();

        return LostPet::factory()->create($attributes + [
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $user->id,
            'contact_id' => Contact::factory()->create(['instagram' => $instagram, 'user_id' => $user->id])->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
        ])->fresh();
    }

    private function attachPhoto(Pet $pet): void
    {
        $image = imagecreatetruecolor(400, 300);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 120, 40));
        ob_start();
        imagejpeg($image, null, 85);
        $jpeg = (string) ob_get_clean();

        $pet->addMediaFromString($jpeg)->usingFileName('photo-'.uniqid().'.jpg')->toMediaCollection('photos');
    }
}
