<?php

namespace Tests\Unit\Services\Process;

use App\Actions\GeoCodeLocation;
use App\Enums\FinderRewardPreference;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Process\ProcessFoundCase;
use App\Services\Process\ProcessFoundCat;
use App\Services\Process\ProcessFoundDog;
use App\Services\Process\ProcessLostCase;
use App\Services\Process\ProcessLostCat;
use App\Services\Process\ProcessLostDog;
use App\Services\Process\ProcessPetPost;
use App\Services\Process\ProcessSeenCase;
use App\Services\Process\ProcessSeenCat;
use App\Services\Process\ProcessSeenDog;
use App\Traits\Voter;
use App\Utils\Enums\FormType;
use App\Utils\Enums\InboxChoice;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The two species of one case kind are the same case: whatever a dog form
 * writes, the cat form must write too. They used to be separate copies, and the
 * cat copies had silently stopped carrying `reserved_details`.
 */
#[CoversClass(ProcessPetPost::class)]
#[CoversClass(ProcessLostCase::class)]
#[CoversClass(ProcessFoundCase::class)]
#[CoversClass(ProcessSeenCase::class)]
class ProcessPetPostTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $geocoder = Mockery::mock(GeoCodeLocation::class);
        $geocoder->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $geocoder);
    }

    /**
     * @return array<string, array{class-string<ProcessPetPost>, string, class-string, string, string}>
     */
    public static function caseKinds(): array
    {
        return [
            'lost dog' => [ProcessLostDog::class, 'LD', LostPet::class, 'lost_at', Species::DOG->value],
            'lost cat' => [ProcessLostCat::class, 'LC', LostPet::class, 'lost_at', Species::CAT->value],
            'found dog' => [ProcessFoundDog::class, 'FD', FoundPet::class, 'found_at', Species::DOG->value],
            'found cat' => [ProcessFoundCat::class, 'FC', FoundPet::class, 'found_at', Species::CAT->value],
            'seen dog' => [ProcessSeenDog::class, 'SD', SeenPet::class, 'seen_at', Species::DOG->value],
            'seen cat' => [ProcessSeenCat::class, 'SC', SeenPet::class, 'seen_at', Species::CAT->value],
        ];
    }

    #[DataProvider('caseKinds')]
    public function test_each_processor_publishes_its_own_kind_and_species(
        string $processor,
        string $formType,
        string $model,
        string $dateColumn,
        string $species,
    ): void {
        $submission = $this->submission($formType);

        resolve($processor)->execute($submission);

        $post = $submission->refresh()->reportable;

        $this->assertInstanceOf($model, $post);
        $this->assertSame($species, $post->species);
        $this->assertSame('2024-01-05', $post->{$dateColumn}->toDateString());
        $this->assertSame('toto', $post->pet_name);
        $this->assertNotNull($post->petable);
        $this->assertNotNull($post->contact);
        $this->assertNotNull($post->location);
    }

    #[DataProvider('caseKinds')]
    public function test_every_kind_is_shared_with_partners_unless_the_owner_says_no(string $processor, string $formType, string $model, string $dateColumn, string $species): void
    {
        $shared = $this->submission($formType);
        $optedOut = $this->submission($formType, ['exchange_optin' => 'N', 'pet_name' => 'luna']);
        $optedIn = $this->submission($formType, ['exchange_optin' => 'Y', 'pet_name' => 'milo']);

        foreach ([$shared, $optedOut, $optedIn] as $submission) {
            resolve($processor)->execute($submission);
        }

        $this->assertInstanceOf($model, $shared->refresh()->reportable);
        $this->assertTrue($shared->reportable->isSharedWithPartners(), 'A payload without the field is shared.');
        $this->assertTrue($optedIn->refresh()->reportable->isSharedWithPartners());
        $this->assertFalse($optedOut->refresh()->reportable->isSharedWithPartners());
        $this->assertNotNull($optedOut->reportable->exchange_opted_out_at);
    }

    /**
     * Caminatas solidarias are opt-in, the reverse of sharing with partners: a
     * payload without the switch stays out.
     */
    #[DataProvider('casesCarryingReservedDetails')]
    public function test_lost_and_found_posts_join_search_walks_only_when_the_owner_asks(string $processor, string $formType): void
    {
        $silent = $this->submission($formType);
        $declined = $this->submission($formType, ['search_walks_optin' => '0', 'pet_name' => 'luna']);
        $joined = $this->submission($formType, ['search_walks_optin' => '1', 'pet_name' => 'milo']);

        foreach ([$silent, $declined, $joined] as $submission) {
            resolve($processor)->execute($submission);
        }

        $this->assertFalse($silent->refresh()->reportable->wantsSearchWalks(), 'A payload without the field stays out.');
        $this->assertFalse($declined->refresh()->reportable->wantsSearchWalks());
        $this->assertTrue($joined->refresh()->reportable->wantsSearchWalks());
    }

    /**
     * The drift this refactor closes: the cat forms dropped the family's
     * reserved details on the floor, where the dog forms kept them.
     *
     * @return array<string, array{class-string<ProcessPetPost>, string}>
     */
    public static function casesCarryingReservedDetails(): array
    {
        return [
            'lost dog' => [ProcessLostDog::class, 'LD'],
            'lost cat' => [ProcessLostCat::class, 'LC'],
            'found dog' => [ProcessFoundDog::class, 'FD'],
            'found cat' => [ProcessFoundCat::class, 'FC'],
        ];
    }

    #[DataProvider('casesCarryingReservedDetails')]
    public function test_reserved_details_and_storytelling_survive_for_both_species(string $processor, string $formType): void
    {
        $submission = $this->submission($formType, [
            'reserved_details' => 'Tiene una cicatriz en la pata trasera.',
            'storytelling' => 'Se escapó cuando abrimos el portón.',
        ]);

        resolve($processor)->execute($submission);

        $post = $submission->refresh()->reportable;

        $this->assertSame('Tiene una cicatriz en la pata trasera.', $post->reserved_details);
        $this->assertSame('Se escapó cuando abrimos el portón.', $post->storytelling);
    }

    #[DataProvider('caseKinds')]
    public function test_a_processor_ignores_a_submission_of_another_kind(
        string $processor,
        string $formType,
        string $model,
        string $dateColumn,
        string $species,
    ): void {
        $submission = $this->submission(FormType::REUNITED_DOG->value);

        resolve($processor)->execute($submission);

        $this->assertNull($submission->refresh()->reportable);
    }

    #[DataProvider('caseKinds')]
    public function test_reprocessing_does_not_duplicate_anything(
        string $processor,
        string $formType,
        string $model,
        string $dateColumn,
        string $species,
    ): void {
        $submission = $this->submission($formType);

        resolve($processor)->execute($submission);
        $first = $submission->refresh()->reportable;

        resolve($processor)->execute($submission);
        $second = $submission->refresh()->reportable;

        $this->assertTrue($first->is($second));
        $this->assertSame(1, $model::query()->where('token', $submission->event_id)->count());
        $this->assertTrue($first->petable->is($second->petable));
    }

    public function test_a_lost_post_expires_in_two_weeks_and_takes_the_families_inbox_choice(): void
    {
        $submission = $this->submission('LD', ['inbox_choice' => InboxChoice::NO->value]);

        resolve(ProcessLostDog::class)->execute($submission);

        $post = $submission->refresh()->reportable;

        $this->assertSame(14, (int) round(now()->diffInDays($post->expires_at, false)));
        $this->assertSame(InboxChoice::NO->value, $post->inbox_choice);
    }

    public function test_a_found_post_runs_longer_and_always_takes_messages(): void
    {
        $submission = $this->submission('FD', ['inbox_choice' => InboxChoice::NO->value]);

        resolve(ProcessFoundDog::class)->execute($submission);

        $post = $submission->refresh()->reportable;

        $this->assertSame(60, (int) round(now()->diffInDays($post->expires_at, false)));
        $this->assertSame(InboxChoice::YES->value, $post->inbox_choice);
    }

    public function test_a_found_post_carries_the_reward_the_finder_offered(): void
    {
        $submission = $this->submission('FD', [
            'reward_optin' => 'Y',
            'reward_type' => 'B',
            'reward_amount' => 50000,
        ]);

        resolve(ProcessFoundDog::class)->execute($submission);

        $post = $submission->refresh()->reportable;

        $this->assertTrue($post->reward_optin);
        $this->assertSame(FinderRewardPreference::CashNow, $post->reward_type);
        $this->assertSame(50000, $post->reward_amount);
    }

    /**
     * A family offers a reward from their live post, never while first
     * reporting, so whatever reward keys a submission carries are ignored.
     */
    public function test_a_first_lost_report_never_sets_a_reward(): void
    {
        $submission = $this->submission('LD', [
            'reward_optin' => 'Y',
            'reward_type' => 'C',
            'reward_amount' => '50000',
            'reward_text' => 'Sin preguntas.',
        ]);

        resolve(ProcessLostDog::class)->execute($submission);

        $post = $submission->refresh()->reportable;

        $this->assertFalse($post->offersReward());
        $this->assertNull($post->reward_type);
        $this->assertNull($post->reward_amount);
        $this->assertNull($post->reward_text);
    }

    /**
     * Casting a vote leaves the whole process unguarded ({@see Voter}),
     * so a found post must not hand the insert a column the table lacks. Under
     * guarding the extra key was dropped and the bug stayed invisible.
     */
    public function test_a_found_reward_is_stored_even_with_mass_assignment_unguarded(): void
    {
        Model::unguard();

        try {
            $submission = $this->submission('FD', [
                'reward_optin' => 'Y',
                'reward_type' => 'B',
                'reward_amount' => 50000,
                'reward_text' => 'Recompensa a convenir',
            ]);

            resolve(ProcessFoundDog::class)->execute($submission);
        } finally {
            Model::reguard();
        }

        $post = $submission->refresh()->reportable;

        $this->assertInstanceOf(FoundPet::class, $post);
        $this->assertSame(FinderRewardPreference::CashNow, $post->reward_type);
    }

    public function test_a_sighting_has_no_expiry(): void
    {
        $submission = $this->submission('SD');

        resolve(ProcessSeenDog::class)->execute($submission);

        $this->assertNull($submission->refresh()->reportable->expires_at);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function submission(string $formType, array $extra = []): FormSubmission
    {
        $eventId = date('Ymd').'-'.$formType.'-'.bin2hex(random_bytes(10));

        return FormSubmission::create([
            'event_id' => $eventId,
            'type' => $formType,
            'form_id' => 'test-form-v1',
            'payload' => json_encode([
                'event_id' => $eventId,
                'contact_name' => 'Ana',
                'contact_phone' => '+5491155551234',
                'contact_email' => 'ana@example.test',
                'pet_name' => 'toto',
                'pet_breed' => 'caniche',
                'pet_gender' => 'F',
                'pet_age' => '5',
                'pet_age_unit' => 'Y',
                'pet_age_estimate' => 'A',
                'pet_size' => '3',
                'pet_colors' => 'negro, blanco',
                'pet_remarks' => null,
                'day' => '5',
                'month' => '1',
                'year' => '2024',
                'location_state' => 'Buenos Aires',
                'location_city' => 'berazategui',
                'location_postal_code' => '1883',
                'location_zone' => 'el pato',
                'location_street' => 'calle 14',
                'location_number' => '1234',
                'location_extra' => 'esq calle 15',
                ...$extra,
            ]),
        ]);
    }
}
