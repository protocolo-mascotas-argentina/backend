<?php

namespace Tests\Feature\QuickPost;

use App\Actions\CompletePetAttributes;
use App\Actions\GeoCodeLocation;
use App\Ai\Agents\PetAttributesAgent;
use App\Http\Controllers\QuickPostController;
use App\Http\Requests\QuickPostRequest;
use App\Jobs\CompletePetAttributesJob;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostDraft;
use App\Models\User;
use App\Services\Process\ProcessFormSubmission;
use App\Services\Process\ProcessFoundCat;
use App\Services\Process\ProcessLostDog;
use App\Services\QuickPost\QuickPostPublisher;
use App\Settings\QuickPostSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * The quick form is only a wrapper: what it publishes has to go through the
 * same processors as a wizard submission, with nothing they read missing.
 */
#[CoversClass(QuickPostPublisher::class)]
#[CoversClass(QuickPostRequest::class)]
#[CoversClass(QuickPostController::class)]
#[CoversClass(ProcessFormSubmission::class)]
class QuickPostPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Queue::fake();
        QuickPostSettings::fake(['enabled' => true, 'dailyLimit' => 3, 'publishBeforeVerify' => true]);
        config(['biz.pet_attributes.ai_enabled' => false]);

        $geocoder = Mockery::mock(GeoCodeLocation::class);
        $geocoder->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $geocoder);
    }

    public function test_a_quick_lost_post_becomes_a_lost_case(): void
    {
        $user = User::factory()->create(['name' => 'Ana Gómez']);
        $submission = $this->publish($user, 'lost', 'perro', ['pet_name' => 'Toby', 'pet_gender' => 'M', 'collar' => 'Y', 'idtag' => 'N']);

        resolve(ProcessLostDog::class)->execute($submission);

        $post = $submission->refresh()->reportable;
        $this->assertInstanceOf(LostPet::class, $post);
        $this->assertSame($user->id, $post->user_id);
        $this->assertSame('Toby', $post->petable->name);
        $this->assertSame('La Plata', $post->location->city);
        $this->assertSame('', $post->location->zone);
        $this->assertSame('Ana Gómez', $post->contact->firstname);
        $this->assertSame('2214567890', $post->contact->mobile);
        $this->assertStringContainsString('repartidor', (string) $post->storytelling);
    }

    public function test_a_quick_found_post_without_name_or_known_sex_becomes_a_found_case(): void
    {
        $user = User::factory()->create();
        $submission = $this->publish($user, 'found', 'gato', ['pet_name' => null, 'pet_gender' => 'U']);

        resolve(ProcessFoundCat::class)->execute($submission);

        $post = $submission->refresh()->reportable;
        $this->assertInstanceOf(FoundPet::class, $post);
        $this->assertSame('U', $post->petable->getRawOriginal('gender'));
    }

    public function test_the_familys_pin_places_the_case_instead_of_geocoding(): void
    {
        $user = User::factory()->create();
        $submission = $this->publish($user, 'lost', 'perro', ['pet_name' => 'Toby', 'pet_gender' => 'M', 'location_lat' => -34.9214521, 'location_lng' => -57.9545881]);

        resolve(ProcessLostDog::class)->execute($submission);

        $location = $submission->refresh()->reportable->location;
        $this->assertEqualsWithDelta(-34.9214521, (float) $location->lat, 0.0000001);
        $this->assertEqualsWithDelta(-57.9545881, (float) $location->lng, 0.0000001);
        $this->assertSame(ProcessFormSubmission::PIN_ACCURACY, $location->accuracy);
    }

    public function test_without_a_pin_the_address_is_geocoded_as_before(): void
    {
        $user = User::factory()->create();
        $submission = $this->publish($user, 'lost', 'perro', ['pet_name' => 'Toby', 'pet_gender' => 'M']);

        resolve(ProcessLostDog::class)->execute($submission);

        $location = $submission->refresh()->reportable->location;
        $this->assertNull($location->lat);
        $this->assertNotSame(ProcessFormSubmission::PIN_ACCURACY, $location->accuracy);
    }

    public function test_the_photo_check_answer_reaches_the_attribute_job(): void
    {
        $user = User::factory()->create();
        $submission = $this->publish($user, 'lost', 'perro', ['pet_name' => 'Toby', 'pet_gender' => 'M']);
        PostDraft::query()->where('event_id', $submission->event_id)->update(['ai_check' => json_encode($this->checked())]);

        resolve(ProcessLostDog::class)->execute($submission);

        Queue::assertPushed(CompletePetAttributesJob::class, fn (CompletePetAttributesJob $job) => ($job->checkedEstimates['estimates']['size']['payload']['size'] ?? null) === 4);
    }

    public function test_the_job_writes_the_checked_answer_without_asking_the_ai_again(): void
    {
        PetAttributesAgent::fake();
        $user = User::factory()->create();
        $submission = $this->publish($user, 'lost', 'perro', ['pet_name' => 'Toby', 'pet_gender' => 'M']);
        resolve(ProcessLostDog::class)->execute($submission);
        $pet = $submission->refresh()->reportable->petable;

        (new CompletePetAttributesJob($pet, checkedEstimates: $this->checked()))->handle(app(CompletePetAttributes::class));

        $pet->refresh();
        $this->assertSame(4, $pet->size);
        $this->assertSame('#000000', $pet->coat_color_1);
        $this->assertSame(9, $pet->ai_attributes['size']['confidence']);
        PetAttributesAgent::assertNeverPrompted();
    }

    public function test_a_post_the_family_said_is_not_a_repeat_is_not_dropped(): void
    {
        $user = User::factory()->create();
        $first = $this->publish($user, 'lost', 'perro', ['pet_name' => 'Toby', 'pet_gender' => 'M']);
        resolve(ProcessLostDog::class)->execute($first);

        $second = FormSubmission::factory()->create([
            'type' => 'LD',
            'event_id' => date('Ymd').'-LD-'.Str::random(20),
            'payload' => json_encode(array_merge($first->getPayload(), ['duplicate_dismissed' => 'Y'])),
        ]);
        resolve(ProcessLostDog::class)->execute($second);

        $this->assertInstanceOf(LostPet::class, $second->refresh()->reportable);
    }

    /**
     * @return array<string, mixed>
     */
    private function checked(): array
    {
        return [
            'source' => 'photo',
            'subject' => 'dog',
            'estimates' => [
                'size' => ['payload' => ['size' => 4], 'confidence' => 9, 'reason' => null, 'guess' => ['size' => 4]],
                'coat_colors' => ['payload' => ['coat_color_1' => '#000000', 'coat_color_2' => '#000000', 'coat_color_3' => '#000000'], 'confidence' => 8, 'reason' => null, 'guess' => []],
            ],
            'problems' => [],
            'at' => now()->toIso8601String(),
        ];
    }

    public function test_the_quick_form_asks_for_an_optional_instagram(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertOk()
            ->assertSee('Tu Instagram')
            ->assertSee('name="contact_instagram"', false)
            ->assertSee('name="instagram_mention"', false);
    }

    public function test_the_quick_form_offers_the_instagram_given_on_an_earlier_post(): void
    {
        $user = User::factory()->create();
        LostPet::factory()->create(['user_id' => $user->id, 'contact_id' => Contact::factory()->create(['instagram' => 'https://www.instagram.com/familia.toby/'])->id]);

        $this->actingAs($user)
            ->get(route('quick-post.found.create', ['species' => 'perro']))
            ->assertOk()
            ->assertSee('familia.toby');
    }

    public function test_the_instagram_and_the_mention_consent_reach_the_case(): void
    {
        $user = User::factory()->create();
        $submission = $this->publish($user, 'lost', 'perro', ['pet_name' => 'Toby', 'pet_gender' => 'M', 'contact_instagram' => '@familia.toby', 'instagram_mention' => '1']);

        resolve(ProcessLostDog::class)->execute($submission);

        $post = $submission->refresh()->reportable;
        $this->assertSame('familia.toby', $post->contact->instagram);
        $this->assertTrue($post->allowsInstagramMention());
    }

    public function test_an_instagram_without_the_tick_is_kept_but_never_named(): void
    {
        $user = User::factory()->create();
        $submission = $this->publish($user, 'lost', 'perro', ['pet_name' => 'Toby', 'pet_gender' => 'M', 'contact_instagram' => 'https://instagram.com/familia.toby?igsh=abc', 'instagram_mention' => '0']);

        resolve(ProcessLostDog::class)->execute($submission);

        $post = $submission->refresh()->reportable;
        $this->assertSame('familia.toby', $post->contact->instagram);
        $this->assertNull($post->instagram_mention_consented_at);
    }

    public function test_the_tick_without_an_instagram_means_nothing(): void
    {
        $user = User::factory()->create();
        $submission = $this->publish($user, 'found', 'gato', ['pet_name' => null, 'pet_gender' => 'U', 'instagram_mention' => '1']);

        resolve(ProcessFoundCat::class)->execute($submission);

        $post = $submission->refresh()->reportable;
        $this->assertNull($post->contact->instagram);
        $this->assertNull($post->instagram_mention_consented_at);
    }

    public function test_an_instagram_username_that_is_too_long_is_refused(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('quick-post.lost.create', ['species' => 'perro']))->assertOk();
        $draft = PostDraft::query()->latest('id')->firstOrFail();

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), ['event_id' => $draft->event_id, 'contact_instagram' => str_repeat('a', 31)])
            ->assertSessionHasErrors(['contact_instagram' => 'Escribí sólo tu usuario de Instagram, por ejemplo familia.toby.']);
    }

    public function test_the_wizards_ask_for_the_mention_with_no_preselected(): void
    {
        $user = User::factory()->create();

        foreach (['lost-dogs.create', 'found-cats.create'] as $form) {
            $this->actingAs($user)
                ->get(route($form, ['completo' => 1]))
                ->assertOk()
                ->assertSee('Instagram (opcional)')
                ->assertSee('name="instagram_mention"', false)
                ->assertSee('<option value="N" selected>', false);
        }
    }

    public function test_a_wizard_answer_counts_only_with_an_account(): void
    {
        $process = resolve(ProcessLostDog::class);

        $this->assertNotNull($process->getInstagramMentionConsentFromRequest(['instagram_mention' => 'Y', 'contact_instagram' => '@familia.toby']));
        $this->assertNull($process->getInstagramMentionConsentFromRequest(['instagram_mention' => 'Y', 'contact_instagram' => '']));
        $this->assertNull($process->getInstagramMentionConsentFromRequest(['instagram_mention' => 'N', 'contact_instagram' => 'familia.toby']));
        $this->assertNull($process->getInstagramMentionConsentFromRequest(['contact_instagram' => 'familia.toby']));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function publish(User $user, string $kind, string $species, array $overrides): FormSubmission
    {
        $this->actingAs($user)->get(route('quick-post.'.$kind.'.create', ['species' => $species]))->assertOk();
        $draft = PostDraft::query()->latest('id')->firstOrFail();

        $photo = 'photo_'.md5(Str::random(16)).'.jpg';
        Storage::disk('public')->put('uploads/'.$draft->event_id.'/'.$photo, 'fake-'.$photo);

        $this->actingAs($user)->post(route('quick-post.'.$kind.'.store', ['species' => $species]), array_merge([
            'event_id' => $draft->event_id,
            'uploaded_photos' => [$photo],
            'day' => now()->day,
            'month' => now()->month,
            'year' => now()->year,
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'storytelling' => 'Se escapó del patio cuando entró el repartidor y salió corriendo hacia la avenida.',
            'collar' => 'N',
            'contact_phone' => '2214567890',
            'contact_phone_confirmation' => '2214567890',
        ], $overrides))->assertSessionHasNoErrors();

        return FormSubmission::query()->where('event_id', $draft->event_id)->sole();
    }
}
