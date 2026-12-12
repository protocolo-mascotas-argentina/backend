<?php

namespace Tests\Feature\QuickPost;

use App\Enums\MediaCategory;
use App\Events\PetBroadcastReady;
use App\Http\Controllers\PostCompletionController;
use App\Listeners\BellPostCompletion;
use App\Mail\CompleteYourPost;
use App\Models\Breed;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostDraft;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\Media\MediaClassification;
use App\Services\QuickPost\PostCompletion;
use App\Services\QuickPost\PostCompletionReminders;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PostCompletion::class)]
#[CoversClass(PostCompletionController::class)]
#[CoversClass(PostCompletionReminders::class)]
#[CoversClass(BellPostCompletion::class)]
class PostCompletionTest extends TestCase
{
    use RefreshDatabase;

    private User $holder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->holder = User::factory()->create();
    }

    public function test_only_the_family_opens_the_checklist(): void
    {
        $post = $this->lostPost();

        $this->get(route('pet.completion.show', $post->petable))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('pet.completion.show', $post->petable))->assertForbidden();
        $this->actingAs($this->holder)->get(route('pet.completion.show', $post->petable))->assertOk();
    }

    public function test_it_asks_only_what_the_post_lacks(): void
    {
        $post = $this->lostPost(['size' => null, 'coat_color_1' => null, 'coat_color_2' => null, 'coat_color_3' => null, 'collar' => 'Y', 'collar_color' => null]);

        $this->assertSame(['size', 'coat_colors', 'photos', 'collar', 'age', 'breed'], app(PostCompletion::class)->gaps($post));

        $this->actingAs($this->holder)
            ->get(route('pet.completion.show', $post->petable))
            ->assertSee('Faltan 6 datos')
            ->assertSee('¿De qué tamaño es?')
            ->assertSee('¿De qué color es el collar?')
            ->assertSee('Sumá más fotos')
            ->assertDontSee('¿Cómo tiene el pelo?');
    }

    public function test_the_photo_check_guess_is_pre_selected(): void
    {
        $post = $this->lostPost(['size' => null]);
        PostDraft::factory()->submitted()->create([
            'event_id' => $post->token,
            'ai_check' => ['source' => 'photo', 'subject' => 'dog', 'estimates' => ['size' => ['payload' => [], 'confidence' => 3, 'reason' => 'baja', 'guess' => ['size' => 4]]], 'problems' => ['size'], 'at' => now()->toIso8601String()],
        ]);

        $response = $this->actingAs($this->holder)->get(route('pet.completion.show', $post->petable));

        $this->assertSame(4, $response->viewData('guesses')['size']);
        $this->assertMatchesRegularExpression('/name="size"\s+value="4"\s+class="peer sr-only"\s+checked/', $response->getContent());
    }

    public function test_answering_the_size_writes_it_through_the_triage_check(): void
    {
        $post = $this->lostPost(['size' => null]);

        $this->actingAs($this->holder)
            ->put(route('pet.completion.update', ['pet' => $post->petable, 'gap' => 'size']), ['size' => 4])
            ->assertRedirect(route('pet.completion.show', $post->petable))
            ->assertSessionHas('completed', 'size');

        $this->assertSame(4, $post->petable->refresh()->size);
        $this->assertNotContains('size', app(PostCompletion::class)->gaps($post->refresh()));
    }

    public function test_a_card_saved_in_the_background_answers_with_what_is_still_missing(): void
    {
        $post = $this->lostPost(['size' => null, 'coat_color_1' => null]);

        $this->actingAs($this->holder)
            ->putJson(route('pet.completion.update', ['pet' => $post->petable, 'gap' => 'size']), ['size' => 3])
            ->assertOk()
            ->assertJsonPath('saved', 'size')
            ->assertJsonPath('gaps', app(PostCompletion::class)->gaps($post->refresh()));

        $this->assertSame(3, $post->petable->refresh()->size);
        $this->assertNotContains('size', app(PostCompletion::class)->gaps($post->refresh()));
        $this->assertContains('coat_colors', app(PostCompletion::class)->gaps($post));
    }

    public function test_a_card_saved_in_the_background_gets_its_errors_back_as_json(): void
    {
        $post = $this->lostPost(['collar' => 'Y', 'collar_color' => null, 'collar_description' => null]);

        $this->actingAs($this->holder)
            ->putJson(route('pet.completion.update', ['pet' => $post->petable, 'gap' => 'collar']), ['idtag' => 'Y'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['collar_color', 'collar_description', 'idtag_description']);
    }

    public function test_cards_post_in_the_background_when_javascript_runs(): void
    {
        $post = $this->lostPost(['size' => null]);

        $this->actingAs($this->holder)->get(route('pet.completion.show', $post->petable))
            ->assertSee('x-data="postCompletion(', false)
            ->assertSee('@submit.prevent="submit"', false);
    }

    public function test_one_colour_fills_all_three(): void
    {
        $post = $this->lostPost(['coat_color_1' => null, 'coat_color_2' => null, 'coat_color_3' => null]);

        $this->actingAs($this->holder)
            ->put(route('pet.completion.update', ['pet' => $post->petable, 'gap' => 'coat_colors']), ['coat_color_1' => '#000000']);

        $pet = $post->petable->refresh();
        $this->assertSame(['#000000', '#000000', '#000000'], [$pet->coat_color_1, $pet->coat_color_2, $pet->coat_color_3]);
    }

    public function test_a_colour_outside_the_palette_is_rejected(): void
    {
        $post = $this->lostPost(['coat_color_1' => null]);

        $this->actingAs($this->holder)
            ->put(route('pet.completion.update', ['pet' => $post->petable, 'gap' => 'coat_colors']), ['coat_color_1' => '#123456'])
            ->assertSessionHasErrors('coat_color_1');
    }

    public function test_collar_age_and_breed_are_written_on_the_pet(): void
    {
        $breed = Breed::query()->create(['species' => Species::DOG->value, 'name' => 'Beagle', 'enabled' => true]);
        $post = $this->lostPost(['collar' => 'Y', 'collar_color' => null, 'collar_description' => null]);
        $collarColor = app(PostCompletion::class)->collarPalette()[0];

        $this->actingAs($this->holder)->put(route('pet.completion.update', ['pet' => $post->petable, 'gap' => 'collar']), [
            'collar_color' => $collarColor, 'collar_description' => 'Cuero con tachas', 'idtag' => 'Y', 'idtag_description' => 'Toby 221',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->holder)->put(route('pet.completion.update', ['pet' => $post->petable, 'gap' => 'age']), ['pet_age_estimate' => 'A']);
        $this->actingAs($this->holder)->put(route('pet.completion.update', ['pet' => $post->petable, 'gap' => 'breed']), ['breed_id' => $breed->id]);

        $pet = $post->petable->refresh();
        $this->assertSame('Cuero con tachas', $pet->collar_description);
        $this->assertSame('Toby 221', $pet->idtag_description);
        $this->assertSame(5, (int) round($pet->date_of_birth->diffInYears($post->lost_at)));
        $this->assertSame($breed->id, $pet->breed_id);
        $this->assertSame('Beagle', $pet->breed);
    }

    public function test_a_gap_already_filled_is_not_overwritten(): void
    {
        $post = $this->lostPost(['size' => 2]);

        $this->actingAs($this->holder)->put(route('pet.completion.update', ['pet' => $post->petable, 'gap' => 'size']), ['size' => 5]);

        $this->assertSame(2, $post->petable->refresh()->size);
    }

    public function test_a_complete_post_says_so(): void
    {
        $post = $this->lostPost($this->completeTraits());
        $this->givePhotos($post->petable);

        $this->actingAs($this->holder)
            ->get(route('pet.completion.show', $post->petable))
            ->assertSee('No falta nada');
    }

    public function test_the_success_page_of_a_quick_post_offers_the_checklist(): void
    {
        $quick = FormSubmission::factory()->create(['type' => 'FD', 'form_id' => 'quick-found-v1']);
        $wizard = FormSubmission::factory()->create(['type' => 'FD', 'form_id' => 'found-dog-v1']);

        $this->get(route('submissions.complete', ['token' => $quick->event_id]))->assertSee('Completá tu publicación');
        $this->get(route('submissions.complete', ['token' => $wizard->event_id]))->assertDontSee('Completá tu publicación');
    }

    public function test_a_processed_quick_post_rings_the_bell(): void
    {
        Notification::fake();
        $post = $this->lostPost(['size' => null]);
        PostDraft::factory()->submitted()->create(['event_id' => $post->token]);

        event(new PetBroadcastReady($post));

        Notification::assertSentTo($this->holder, InAppNotification::class);
    }

    public function test_wizard_posts_and_complete_posts_ring_no_bell(): void
    {
        Notification::fake();
        $wizardPost = $this->lostPost(['size' => null]);
        $completePost = $this->foundPost($this->completeTraits());
        $this->givePhotos($completePost->petable);
        PostDraft::factory()->submitted()->create(['event_id' => $completePost->token]);

        event(new PetBroadcastReady($wizardPost));
        event(new PetBroadcastReady($completePost));

        Notification::assertNothingSent();
    }

    public function test_two_hours_later_the_holder_gets_one_email(): void
    {
        Mail::fake();
        $post = $this->foundPost(['size' => null]);
        $draft = $this->publishedDraft($post, hoursAgo: 3);

        $this->artisan('app:remind-post-completion')->assertSuccessful();
        $this->artisan('app:remind-post-completion')->assertSuccessful();

        Mail::assertQueued(CompleteYourPost::class, 1);
        Mail::assertQueued(CompleteYourPost::class, fn (CompleteYourPost $mail) => ! $mail->lastCall && $mail->hasTo($this->holder->email));
        $this->assertNotNull($draft->refresh()->completion_reminded_at);
    }

    public function test_a_lost_post_gets_the_email(): void
    {
        Mail::fake();
        $post = $this->lostPost(['size' => null]);
        $this->publishedDraft($post, hoursAgo: 3);

        app(PostCompletionReminders::class)->sendDue();

        Mail::assertQueued(CompleteYourPost::class);
    }

    public function test_the_last_call_is_only_about_size_and_colour(): void
    {
        Mail::fake();
        $missingSize = $this->foundPost(['size' => null]);
        $missingBreed = $this->foundPost();
        $this->publishedDraft($missingSize, hoursAgo: 25, reminded: true);
        $this->publishedDraft($missingBreed, hoursAgo: 25, reminded: true);

        app(PostCompletionReminders::class)->sendDue();

        Mail::assertQueued(CompleteYourPost::class, 1);
        Mail::assertQueued(CompleteYourPost::class, fn (CompleteYourPost $mail) => $mail->lastCall && $mail->gaps === ['size'] && $mail->post->is($missingSize));
    }

    public function test_old_and_closed_posts_are_left_alone(): void
    {
        Mail::fake();
        $this->publishedDraft($this->foundPost(['size' => null]), hoursAgo: 24 * 5);
        $this->publishedDraft($this->foundPost(['size' => null], ['status' => PostStatus::REUNITED->value]), hoursAgo: 3);

        app(PostCompletionReminders::class)->sendDue();

        Mail::assertNothingQueued();
    }

    /**
     * @param  array<string, mixed>  $pet
     */
    private function lostPost(array $pet = []): LostPet
    {
        return LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $this->pet($pet)->id,
            'user_id' => $this->holder->id,
            'lost_at' => now()->subDay(),
            'status' => PostStatus::ACTIVE->value,
        ]);
    }

    /**
     * @param  array<string, mixed>  $pet
     * @param  array<string, mixed>  $post
     */
    private function foundPost(array $pet = [], array $post = []): FoundPet
    {
        return FoundPet::factory()->create(array_merge([
            'petable_type' => Pet::class,
            'petable_id' => $this->pet($pet)->id,
            'user_id' => $this->holder->id,
        ], $post));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function pet(array $overrides): Pet
    {
        return Pet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'size' => 3,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#000000',
            'coat_color_3' => '#000000',
            'coat_length' => 1,
            'collar' => 'N',
            'date_of_birth' => null,
            'breed_id' => null,
        ], $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    private function completeTraits(): array
    {
        return [
            'date_of_birth' => now()->subYears(3),
            'breed_id' => Breed::query()->firstOrCreate(['species' => Species::DOG->value, 'name' => 'Mestizo'], ['enabled' => true])->id,
        ];
    }

    private function givePhotos(Pet $pet): void
    {
        foreach (range(1, PostCompletion::MIN_PHOTOS) as $i) {
            $pet->addMedia(UploadedFile::fake()->image("p{$i}.jpg", 20, 20))
                ->withCustomProperties([
                    MediaClassification::KEY_CATEGORY => MediaCategory::PetPhoto->value,
                    MediaClassification::KEY_VISIBILITY => 1,
                ])
                ->toMediaCollection('photos');
        }
    }

    private function publishedDraft(LostPet|FoundPet $post, int $hoursAgo, bool $reminded = false): PostDraft
    {
        $submission = FormSubmission::factory()->create(['event_id' => $post->token, 'form_id' => 'quick-found-v1']);
        $submission->reportable()->associate($post)->save();

        return PostDraft::factory()->create([
            'event_id' => $post->token,
            'form_submission_id' => $submission->id,
            'submitted_at' => now()->subHours($hoursAgo),
            'completion_reminded_at' => $reminded ? now()->subHours($hoursAgo - 2) : null,
        ]);
    }
}
