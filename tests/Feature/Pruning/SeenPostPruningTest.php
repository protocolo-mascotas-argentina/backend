<?php

namespace Tests\Feature\Pruning;

use App\Console\Commands\PrunePetPosts;
use App\Enums\MatchAlertReason;
use App\Enums\PetPostKind;
use App\Enums\SighterAnswer;
use App\Http\Controllers\ArchivedPostController;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\ExchangeChange;
use App\Models\FormSubmission;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPostTombstone;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\ReunitedPet;
use App\Models\ReviewList;
use App\Models\ReviewListEntry;
use App\Models\SeenPet;
use App\Models\SighterVerdict;
use App\Models\User;
use App\Models\Vote;
use App\Services\Pruning\PetPostPruner;
use App\Services\Pruning\PruneVerdict;
use App\Services\Pruning\SeenPostPrunePolicy;
use App\Services\Pruning\TombstonePhoto;
use App\Services\Reporting\PostCounts;
use App\Services\Reporting\ProvinceSummaryService;
use App\Settings\MatchingSettings;
use App\Settings\PruningSettings;
use App\Utils\Enums\PostStatus;
use App\Utils\Votes\VoteItems;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Seen posts quiet for 90 days with no open pair become tombstones: counted in
 * the statistics, auditable with one small photo, everything else deleted.
 */
#[CoversClass(PetPostPruner::class)]
#[CoversClass(SeenPostPrunePolicy::class)]
#[CoversClass(TombstonePhoto::class)]
#[CoversClass(PrunePetPosts::class)]
#[CoversClass(ArchivedPostController::class)]
#[CoversClass(PostCounts::class)]
class SeenPostPruningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake(PetPostTombstone::PHOTO_DISK);
        PruningSettings::fake(['enabled' => true, 'seenAfterDays' => 90, 'dailyLimit' => 200]);
        MatchingSettings::fake(['matchThreshold' => 60.0]);
    }

    public function test_an_old_quiet_seen_post_becomes_a_tombstone_and_everything_linked_goes(): void
    {
        $seen = $this->oldSeenPost();
        $pet = $seen->petable;
        $this->attachPhoto($pet);
        $submission = FormSubmission::factory()->create(['reportable_type' => SeenPet::class, 'reportable_id' => $seen->id]);
        $sighting = QuickSightseeing::factory()->create([
            'linked_post_type' => SeenPet::class,
            'linked_post_id' => $seen->id,
            'app_author_key' => str_repeat('k', 43),
            'app_case_id' => 'CASE-1',
        ]);
        $sightingForm = $sighting->form_submission_id;
        Storage::disk('public')->put("uploads/{$submission->event_id}/a.jpg", 'x');
        $weakPair = $this->pair($seen, match: 10);
        $conversation = Conversation::query()->create(['kind' => 'post', 'subject_type' => SeenPet::class, 'subject_id' => $seen->id]);
        activity()->performedOn($seen)->log('algo');

        $tombstone = $this->pruner()->prune($this->policy(), $seen);

        $this->assertSame(PetPostKind::Seen, $tombstone->kind);
        $this->assertSame($seen->id, $tombstone->post_id);
        $this->assertSame($pet->id, $tombstone->pet_id);
        $this->assertSame('Buenos Aires', $tombstone->province);
        $this->assertSame('CABA', $tombstone->city);
        $this->assertSame(PostStatus::EXPIRED->value, $tombstone->status);
        $this->assertSame($sighting->id, $tombstone->quick_sightseeing_id);
        $this->assertSame(str_repeat('k', 43), $tombstone->app_author_key);
        $this->assertSame('CASE-1', $tombstone->app_case_id);
        $this->assertNotNull($tombstone->photo_path);
        Storage::disk(PetPostTombstone::PHOTO_DISK)->assertExists($tombstone->photo_path);
        [$width, $height] = getimagesizefromstring(Storage::disk(PetPostTombstone::PHOTO_DISK)->get($tombstone->photo_path));
        $this->assertLessThanOrEqual(TombstonePhoto::SIZE, max($width, $height));

        $this->assertNull(SeenPet::query()->find($seen->id));
        $this->assertNull(Pet::query()->find($pet->id));
        $this->assertNull(Location::query()->find($seen->location_id));
        $this->assertNull(Contact::withTrashed()->find($seen->contact_id));
        $this->assertNull(QuickSightseeing::query()->find($sighting->id));
        $this->assertNull(FormSubmission::withTrashed()->find($submission->id));
        $this->assertNull(FormSubmission::withTrashed()->find($sightingForm));
        $this->assertNull(PetSightseeing::query()->find($weakPair->id));
        $this->assertNull(Conversation::query()->find($conversation->id));
        $this->assertFalse(Activity::query()->where('subject_type', SeenPet::class)->where('subject_id', $seen->id)->exists());
        Storage::disk('public')->assertMissing("uploads/{$submission->event_id}");
        $this->assertSame(0, $pet->media()->count());
    }

    public function test_a_contact_or_location_another_post_uses_is_kept(): void
    {
        $seen = $this->oldSeenPost();
        $other = SeenPet::factory()->create(['contact_id' => $seen->contact_id, 'location_id' => $seen->location_id]);

        $this->pruner()->prune($this->policy(), $seen);

        $this->assertNotNull(Contact::query()->find($other->contact_id));
        $this->assertNotNull(Location::query()->find($other->location_id));
    }

    public function test_a_post_without_a_public_photo_keeps_no_photo(): void
    {
        $tombstone = $this->pruner()->prune($this->policy(), $this->oldSeenPost());

        $this->assertNull($tombstone->photo_path);
    }

    public function test_only_posts_quiet_past_the_cutoff_and_never_reunited_are_candidates(): void
    {
        $old = $this->oldSeenPost();
        $this->oldSeenPost(['created_at' => now()->subDays(30), 'bumped_at' => now()->subDays(30)]);
        $this->oldSeenPost(['bumped_at' => now()->subDays(10)]);
        $this->oldSeenPost(['status' => PostStatus::REUNITED->value]);
        $this->oldSeenPost(['reunited_pet_id' => ReunitedPet::factory()->create()->id]);

        $ids = $this->policy()->candidates(now()->subDays(90))->pluck('id')->all();

        $this->assertSame([$old->id], $ids);
    }

    public function test_a_strong_pair_with_a_lost_post_still_searching_holds_the_post(): void
    {
        $seen = $this->oldSeenPost();
        $pair = $this->pair($seen, match: 50);

        $this->assertSame(PruneVerdict::OpenPair, $this->verdict($seen));

        $pair->lostPet->update(['status' => PostStatus::EXPIRED->value]);

        $this->assertSame(PruneVerdict::Prunable, $this->verdict($seen));
    }

    public function test_a_pair_a_person_acted_on_holds_the_post_whatever_its_score(): void
    {
        $photo = $this->oldSeenPost();
        $this->pair($photo, match: 5, attributes: ['alert_reason' => MatchAlertReason::Photo]);

        $rescued = $this->oldSeenPost();
        $this->pair($rescued, match: 5, attributes: ['rescued_at' => now()->subYear()]);

        $verdict = $this->oldSeenPost();
        $pair = $this->pair($verdict, match: 5);
        SighterVerdict::query()->create(['pet_sightseeing_id' => $pair->id, 'quick_sightseeing_id' => QuickSightseeing::factory()->create()->id, 'user_id' => User::factory()->create()->id, 'answer' => SighterAnswer::ThisIsIt]);

        foreach ([$photo, $rescued, $verdict] as $seen) {
            $this->assertSame(PruneVerdict::OpenPair, $this->verdict($seen));
        }
    }

    public function test_a_pair_in_a_live_review_list_holds_the_post_until_the_list_expires(): void
    {
        $seen = $this->oldSeenPost();
        $pair = $this->pair($seen, match: 5);
        $list = ReviewList::query()->create(['title' => 'Lista', 'created_by_user_id' => User::factory()->create()->id, 'expires_at' => now()->addWeek()]);
        ReviewListEntry::query()->create(['review_list_id' => $list->id, 'pairable_type' => $pair->getMorphClass(), 'pairable_id' => $pair->id, 'position' => 1]);

        $this->assertSame(PruneVerdict::OpenPair, $this->verdict($seen));

        $list->update(['expires_at' => now()->subDay()]);

        $this->assertSame(PruneVerdict::Prunable, $this->verdict($seen));
    }

    public function test_recent_votes_on_its_pairs_keep_the_post_alive(): void
    {
        $seen = $this->oldSeenPost();
        $pair = $this->pair($seen, match: 5);
        $vote = Vote::query()->create(['user_id' => User::factory()->create()->id, 'votable_type' => $pair->getMorphClass(), 'votable_id' => $pair->id, 'vote_type' => VoteItems::UP]);

        $this->assertSame(PruneVerdict::RecentActivity, $this->verdict($seen));

        $vote->forceFill(['created_at' => now()->subDays(100)])->save();

        $this->assertSame(PruneVerdict::Prunable, $this->verdict($seen));
    }

    public function test_a_pet_with_another_post_is_never_pruned(): void
    {
        $seen = $this->oldSeenPost();
        LostPet::factory()->create(['petable_type' => Pet::class, 'petable_id' => $seen->petable_id]);

        $this->assertSame(PruneVerdict::SharedPet, $this->verdict($seen));
    }

    public function test_a_shared_post_is_deleted_from_the_partner_feed(): void
    {
        config(['biz.exchange.enabled' => true]);
        $seen = $this->oldSeenPost();
        ExchangeChange::query()->updateOrCreate(['post_type' => SeenPet::class, 'post_id' => $seen->id], [
            'event' => ExchangeChange::UPSERT,
            'origin_id' => 'x', 'origin_url' => 'https://example.org', 'kind' => 'seen', 'species' => 'D',
            'state' => 'Buenos Aires', 'occurred_at' => now()->subMonths(4),
        ]);

        $this->pruner()->prune($this->policy(), $seen);

        $this->assertSame(ExchangeChange::DELETE, ExchangeChange::query()->where('post_type', SeenPet::class)->where('post_id', $seen->id)->sole()->event);
    }

    public function test_the_dry_run_counts_by_verdict_and_touches_nothing(): void
    {
        $this->oldSeenPost();
        $held = $this->oldSeenPost();
        $this->pair($held, match: 90);

        $this->artisan('app:prune-pet-posts', ['--dry-run' => true])
            ->expectsTable(['Veredicto', 'Publicaciones'], [
                [PruneVerdict::Prunable->label(), 1],
                [PruneVerdict::OpenPair->label(), 1],
                [PruneVerdict::RecentActivity->label(), 0],
                [PruneVerdict::SharedPet->label(), 0],
            ])
            ->assertSuccessful();

        $this->assertSame(2, SeenPet::query()->count());
        $this->assertSame(0, PetPostTombstone::query()->count());
    }

    public function test_the_command_does_nothing_while_switched_off(): void
    {
        PruningSettings::fake(['enabled' => false, 'seenAfterDays' => 90, 'dailyLimit' => 200]);
        $this->oldSeenPost();

        $this->artisan('app:prune-pet-posts')->assertSuccessful();

        $this->assertSame(1, SeenPet::query()->count());
    }

    public function test_the_command_prunes_up_to_the_limit_and_skips_held_posts(): void
    {
        $first = $this->oldSeenPost();
        $second = $this->oldSeenPost();
        $held = $this->oldSeenPost();
        $this->pair($held, match: 90);
        $fresh = SeenPet::factory()->create();

        $this->artisan('app:prune-pet-posts', ['--limit' => 1])->assertSuccessful();

        $this->assertEqualsCanonicalizing([$second->id, $held->id, $fresh->id], SeenPet::query()->pluck('id')->all());
        $this->assertSame([$first->id], PetPostTombstone::query()->pluck('post_id')->all());

        $this->artisan('app:prune-pet-posts')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$held->id, $fresh->id], SeenPet::query()->pluck('id')->all());
    }

    public function test_a_link_to_a_pruned_post_answers_gone(): void
    {
        $seen = $this->oldSeenPost();
        $petId = $seen->petable_id;
        $this->pruner()->prune($this->policy(), $seen);

        $this->get(route('pet.profile', $petId))
            ->assertStatus(410)
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSee('Este avistamiento fue archivado')
            ->assertSee('MMN '.$petId);

        $this->get(route('pet.profile', 987654321))->assertNotFound();
    }

    public function test_pruned_posts_still_count_in_the_statistics(): void
    {
        SeenPet::factory()->create();
        $this->pruner()->prune($this->policy(), $this->oldSeenPost());
        $counts = app(PostCounts::class);

        $this->assertSame(2, $counts->total(PetPostKind::Seen));
        $this->assertSame(2, $counts->createdBetween(PetPostKind::Seen, now()->subYear(), now()));
        $this->assertSame(1, $counts->createdBetween(PetPostKind::Seen, now()->subDays(200), now()->subDays(100)));

        $summary = app(ProvinceSummaryService::class);
        $this->assertSame(2, $summary->totals($summary->summary('seen'))['total']);
        $this->assertSame(2, $summary->totals($summary->summary())['by_type']['seen']['total']);
    }

    public function test_system_staff_see_the_archive_with_its_photo_and_set_the_switch(): void
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');
        $seen = $this->oldSeenPost();
        $this->attachPhoto($seen->petable);
        $tombstone = $this->pruner()->prune($this->policy(), $seen);

        $this->get(route('admin.system.tombstones.index'))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('admin.system.tombstones.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.system.tombstones.photo', $tombstone))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.system.tombstones.index', ['tipo' => 'seen', 'provincia' => 'Buenos Aires']))
            ->assertOk()
            ->assertSee('MMN '.$tombstone->pet_id);
        $this->actingAs($admin)->get(route('admin.system.tombstones.photo', $tombstone))->assertOk();

        $this->actingAs($admin)->put(route('admin.system.tombstones.settings'), ['enabled' => '0', 'seen_after_days' => 120, 'daily_limit' => 50])
            ->assertRedirect(route('admin.system.tombstones.index'));
        $settings = app(PruningSettings::class);
        $this->assertFalse($settings->enabled);
        $this->assertSame(120, $settings->seenAfterDays);
        $this->assertSame(50, $settings->dailyLimit);

        $this->actingAs($admin)->put(route('admin.system.tombstones.settings'), ['enabled' => '1', 'seen_after_days' => 5, 'daily_limit' => 50])
            ->assertSessionHasErrors('seen_after_days');
    }

    private function verdict(SeenPet $seen): PruneVerdict
    {
        return $this->policy()->verdict($seen->fresh(), now()->subDays(90));
    }

    private function policy(): SeenPostPrunePolicy
    {
        return app(SeenPostPrunePolicy::class);
    }

    private function pruner(): PetPostPruner
    {
        return app(PetPostPruner::class);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function oldSeenPost(array $attributes = []): SeenPet
    {
        return SeenPet::factory()->create([
            'status' => PostStatus::EXPIRED->value,
            'seen_at' => now()->subDays(130),
            'created_at' => now()->subDays(120),
            'bumped_at' => now()->subDays(120),
            ...$attributes,
        ])->fresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function pair(SeenPet $seen, float $match, array $attributes = []): PetSightseeing
    {
        return PetSightseeing::query()->create([
            'lost_pet_id' => LostPet::factory()->create(['status' => PostStatus::ACTIVE->value])->id,
            'seen_pet_id' => $seen->id,
            'score' => $match,
            'match' => $match,
            'version' => 1,
            'distance' => 1,
            'votes_balance' => 0,
            ...$attributes,
        ]);
    }

    private function attachPhoto(Pet $pet): void
    {
        $image = imagecreatetruecolor(800, 600);
        imagefill($image, 0, 0, imagecolorallocate($image, 120, 80, 40));
        ob_start();
        imagejpeg($image, null, 85);
        $content = (string) ob_get_clean();
        imagedestroy($image);

        $pet->addMediaFromString($content)->usingFileName('photo.jpg')->toMediaCollection('photos');
        $pet->unsetRelation('media');
    }
}
