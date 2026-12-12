<?php

namespace Tests\Feature;

use App\Enums\InstagramPostStatus;
use App\Http\Controllers\Admin\InstagramPublishingController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\InstagramPost;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostVelita;
use App\Models\User;
use App\Services\Instagram\InstagramReadiness;
use App\Services\Instagram\InstagramSuggestions;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(InstagramReadiness::class)]
#[CoversClass(InstagramSuggestions::class)]
#[CoversClass(InstagramPublishingController::class)]
#[CoversClass(InstagramPost::class)]
class InstagramSuggestionsTest extends TestCase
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

    public function test_a_complete_reachable_case_is_ready(): void
    {
        $post = $this->readyLostPost();

        $result = app(InstagramReadiness::class)->evaluate($post);

        $this->assertTrue($result->ready, implode(' ', $result->problems));
        $this->assertSame(2, $result->photos);
        $this->assertGreaterThan(0, $result->score);
    }

    public function test_a_lost_case_with_one_photo_is_not_ready_but_a_found_one_is(): void
    {
        $lost = $this->readyLostPost(photos: 1);
        $found = $this->readyPost(FoundPet::class, photos: 1);

        $this->assertContains('Tiene 1 foto pública del animal y hacen falta 2.', app(InstagramReadiness::class)->evaluate($lost)->problems);
        $this->assertTrue(app(InstagramReadiness::class)->evaluate($found)->ready);
    }

    public function test_missing_size_stops_the_case(): void
    {
        $post = $this->readyLostPost(['size' => null]);

        $this->assertContains('Le falta el tamaño del animal.', app(InstagramReadiness::class)->evaluate($post)->problems);
    }

    public function test_a_family_that_stopped_answering_is_not_suggested(): void
    {
        $post = $this->readyLostPost();
        $post->user->forceFill(['last_seen' => now()->subDays(30)])->save();
        LostPet::query()->whereKey($post->id)->update(['created_at' => now()->subDays(40), 'bumped_at' => now()->subDays(20)]);

        $result = app(InstagramReadiness::class)->evaluate($post->fresh());

        $this->assertFalse($result->ready);
        $this->assertContains('Nadie respondió ni movió el caso en los últimos 14 días.', $result->problems);
    }

    public function test_an_old_case_with_a_recent_velita_is_still_ready(): void
    {
        $post = $this->readyLostPost();
        $post->user->forceFill(['last_seen' => now()->subDays(30)])->save();
        LostPet::query()->whereKey($post->id)->update(['created_at' => now()->subMonths(6), 'bumped_at' => now()->subMonths(2)]);
        PostVelita::query()->create(['post_type' => $post->getMorphClass(), 'post_id' => $post->id, 'user_id' => $post->user_id, 'lit_at' => now()->subHour(), 'burns_out_at' => now()->addDay()]);

        $result = app(InstagramReadiness::class)->evaluate($post->fresh());

        $this->assertTrue($result->ready, implode(' ', $result->problems));
        $this->assertContains('velita encendida', $result->notes);
    }

    public function test_a_bounced_email_stops_the_case(): void
    {
        $post = $this->readyLostPost();
        $post->user->forceFill(['email_bounced_at' => now()])->save();
        $post->contact->forceFill(['email' => null])->save();

        $this->assertContains('No tiene un e-mail que funcione.', app(InstagramReadiness::class)->evaluate($post->fresh())->problems);
    }

    public function test_a_restricted_holder_stops_the_case(): void
    {
        $post = $this->readyLostPost();
        $post->user->forceFill(['banned_at' => now()])->save();

        $this->assertFalse(app(InstagramReadiness::class)->evaluate($post->fresh())->ready);
    }

    public function test_suggestions_list_ready_cases_best_first(): void
    {
        $two = $this->readyLostPost(photos: 2);
        $three = $this->readyLostPost(photos: 3);
        $this->readyLostPost(photos: 1);

        $suggestions = app(InstagramSuggestions::class)->list(fresh: true);

        $this->assertSame([$three->id, $two->id], $suggestions->map(fn ($suggestion) => $suggestion->post->id)->all());
    }

    public function test_suggestions_leave_out_opted_out_published_and_dismissed_cases(): void
    {
        $optedOut = $this->readyLostPost(postAttributes: ['instagram_opted_out_at' => now()]);
        $published = $this->readyLostPost();
        InstagramPost::factory()->create(['pet_id' => $published->petable_id]);
        $dismissed = $this->readyLostPost();
        InstagramPost::factory()->dismissed()->create(['pet_id' => $dismissed->petable_id]);
        $failed = $this->readyLostPost();
        InstagramPost::factory()->failed()->create(['pet_id' => $failed->petable_id]);

        $ids = app(InstagramSuggestions::class)->list(fresh: true)->map(fn ($suggestion) => $suggestion->post->id)->all();

        $this->assertSame([$failed->id], $ids);
    }

    public function test_a_case_published_after_the_list_was_cached_drops_off(): void
    {
        $post = $this->readyLostPost();
        $suggestions = app(InstagramSuggestions::class);
        $this->assertCount(1, $suggestions->list(fresh: true));

        InstagramPost::factory()->create(['pet_id' => $post->petable_id]);

        $this->assertCount(0, $suggestions->list());
    }

    public function test_admin_page_lists_suggestions_and_can_dismiss_one(): void
    {
        $post = $this->readyLostPost();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.instagram.index', ['refrescar' => 1]))
            ->assertOk()
            ->assertSee('data-instagram-suggestions', false)
            ->assertSee($post->petable->reference());

        $this->actingAs($admin)
            ->post(route('admin.instagram.dismiss'), ['reference' => $post->petable->reference()])
            ->assertRedirect(route('admin.instagram.index'));

        $this->assertDatabaseHas('instagram_posts', ['pet_id' => $post->petable_id, 'status' => InstagramPostStatus::Dismissed->value, 'user_id' => $admin->id]);
        $this->assertCount(0, app(InstagramSuggestions::class)->list());
    }

    public function test_preview_page_explains_readiness(): void
    {
        $post = $this->readyLostPost(photos: 1);

        $this->actingAs($this->admin())
            ->get(route('admin.instagram.index', ['referencia' => $post->petable->reference()]))
            ->assertOk()
            ->assertSee('No cumple para sugerirse')
            ->assertSee('hacen falta 2')
            ->assertSee('La familia no autorizó mencionar su cuenta.');
    }

    public function test_dismissing_needs_system_permission(): void
    {
        $post = $this->readyLostPost();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.instagram.dismiss'), ['reference' => $post->petable->reference()])
            ->assertForbidden();
    }

    public function test_a_published_case_whose_family_opted_out_is_listed_for_removal(): void
    {
        $post = $this->readyLostPost();
        $published = InstagramPost::factory()->create(['pet_id' => $post->petable_id, 'permalink' => 'https://www.instagram.com/p/borrar/']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.instagram.index'))->assertDontSee('data-instagram-removals', false);

        $post->update(['instagram_opted_out_at' => now()]);

        $this->actingAs($admin)
            ->get(route('admin.instagram.index'))
            ->assertSee('data-instagram-removals', false)
            ->assertSee('https://www.instagram.com/p/borrar/', false);

        $this->actingAs($admin)
            ->post(route('admin.instagram.removed', $published))
            ->assertRedirect(route('admin.instagram.index'));

        $published->refresh();
        $this->assertNotNull($published->removed_at);
        $this->assertSame($admin->id, $published->removed_by);
        $this->assertSame(0, InstagramPost::query()->awaitingRemoval()->count());
        $this->assertSame(0, InstagramPost::query()->linkable()->count());
    }

    /**
     * @param  array<string, mixed>  $petAttributes
     * @param  array<string, mixed>  $postAttributes
     */
    private function readyLostPost(array $petAttributes = [], int $photos = 2, array $postAttributes = []): LostPet
    {
        /** @var LostPet */
        return $this->readyPost(LostPet::class, $petAttributes, $photos, $postAttributes);
    }

    /**
     * @param  class-string<LostPet|FoundPet>  $model
     * @param  array<string, mixed>  $petAttributes
     * @param  array<string, mixed>  $postAttributes
     */
    private function readyPost(string $model, array $petAttributes = [], int $photos = 2, array $postAttributes = []): LostPet|FoundPet
    {
        $pet = Pet::factory()->create($petAttributes + [
            'name' => 'Toby',
            'species' => Species::DOG->value,
            'gender' => 'M',
            'size' => 3,
            'coat_length' => 1,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'description' => 'Es muy bueno y miedoso, se escapó por un portón abierto durante la tormenta.',
        ]);

        for ($i = 0; $i < $photos; $i++) {
            $this->attachPhoto($pet);
        }

        $user = User::factory()->create(['last_seen' => now()]);

        return $model::factory()->create($postAttributes + [
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $user->id,
            'contact_id' => Contact::factory()->create(['user_id' => $user->id])->id,
            'location_id' => Location::factory()->create(['zone' => 'Villa Luzuriaga', 'city' => 'La Matanza', 'state' => 'Buenos Aires'])->id,
            'status' => PostStatus::ACTIVE->value,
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

    private function admin(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        return $user;
    }
}
