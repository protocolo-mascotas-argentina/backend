<?php

namespace Tests\Feature;

use App\Console\Commands\InstagramPublishDueCommand;
use App\Enums\InstagramPostStatus;
use App\Enums\InstagramScheduleOrigin;
use App\Jobs\PublishInstagramPostJob;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\InstagramPost;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetSupport;
use App\Models\PostVelita;
use App\Models\User;
use App\Services\Instagram\InstagramAutoQueue;
use App\Services\Instagram\InstagramSchedule;
use App\Settings\InstagramScheduleSettings;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(InstagramAutoQueue::class)]
#[CoversClass(InstagramSchedule::class)]
#[CoversClass(InstagramPublishDueCommand::class)]
class InstagramAutoQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Http::fake();
        Queue::fake();

        config([
            'media-library.disk_name' => 'public',
            'services.instagram_publishing.dry_run' => true,
            'services.telegram-bot-api.chat_id' => null,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));

        $settings = app(InstagramScheduleSettings::class);
        $settings->enabled = true;
        $settings->paused = false;
        $settings->pauseReason = null;
        $settings->slots = ['10:00', '14:00', '19:00'];
        $settings->dailyCap = 2;
        $settings->minGapMinutes = 30;
        $settings->autoQueueFound = true;
        $settings->autoQueueLost = true;
        $settings->foundDelayMinutes = 30;
        $settings->foundDailyCap = 5;
        $settings->save();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_a_found_case_queues_itself_after_the_delay_at_its_own_time(): void
    {
        $post = $this->readyPost(FoundPet::class, ['created_at' => now()->subMinutes(10)]);

        $this->assertSame([], $this->autoQueue()->run());

        Carbon::setTestNow(now()->addMinutes(25));
        $queued = $this->autoQueue()->run();

        $this->assertCount(1, $queued);
        $this->assertSame($post->petable_id, $queued[0]->pet_id);
        $this->assertSame('2026-12-07 08:25', $queued[0]->scheduled_for->format('Y-m-d H:i'), 'Its delay ended at 08:20, so it goes on this run.');
        $this->assertTrue($queued[0]->schedule_pinned);
        $this->assertSame(InstagramScheduleOrigin::AutoFound, $queued[0]->schedule_origin);

        $this->assertSame([], $this->autoQueue()->run(), 'A case is queued only once.');
    }

    public function test_a_due_found_case_goes_out_before_an_earlier_due_case(): void
    {
        $staffRow = InstagramPost::factory()->scheduled()->create([
            'pet_id' => $this->readyPost(LostPet::class)->petable_id,
            'scheduled_for' => now()->subMinutes(5),
        ]);
        $found = $this->readyPost(FoundPet::class, ['created_at' => now()->subMinutes(40)]);

        $this->artisan('app:instagram-publish-due')->expectsOutputToContain('queued by itself')->assertSuccessful();

        $foundRow = InstagramPost::query()->where('pet_id', $found->petable_id)->sole();
        $this->assertSame(InstagramPostStatus::Pending, $foundRow->status);
        $this->assertSame(InstagramPostStatus::Scheduled, $staffRow->fresh()->status);
        Queue::assertPushed(PublishInstagramPostJob::class, 1);
    }

    public function test_a_found_case_not_ready_waits_and_queues_once_completed_inside_the_window(): void
    {
        $post = $this->readyPost(FoundPet::class, ['created_at' => now()->subHour()], ['size' => null]);

        $this->assertSame([], $this->autoQueue()->run());

        $post->petable->update(['size' => 3]);
        $queued = $this->autoQueue()->run();

        $this->assertCount(1, $queued);
        $this->assertSame('2026-12-07 08:00', $queued[0]->scheduled_for->format('Y-m-d H:i'), 'Past its delay, it goes now.');

        $late = $this->readyPost(FoundPet::class, ['created_at' => now()->subHours(InstagramAutoQueue::WINDOW_HOURS + 1)]);
        $this->assertSame([], $this->autoQueue()->run());
        $this->assertFalse(InstagramPost::query()->where('pet_id', $late->petable_id)->exists());
    }

    public function test_found_cases_have_their_own_daily_cap_and_leave_the_regular_slots_alone(): void
    {
        $settings = app(InstagramScheduleSettings::class);
        $settings->foundDailyCap = 1;
        $settings->save();

        $this->readyPost(FoundPet::class, ['created_at' => now()->subHour()]);
        $this->readyPost(FoundPet::class, ['created_at' => now()->subHour()]);

        $this->assertCount(1, $this->autoQueue()->run());
        $this->assertSame('2026-12-07 10:00', app(InstagramSchedule::class)->nextFreeSlot()->format('Y-m-d H:i'));
    }

    public function test_a_lost_case_queues_itself_at_the_end_after_a_velita_or_an_apoyo(): void
    {
        $quiet = $this->readyPost(LostPet::class);
        $staleVelita = $this->readyPost(LostPet::class);
        PostVelita::factory()->litFor($staleVelita)->burntOut(InstagramAutoQueue::WINDOW_HOURS)->create();

        $this->assertSame([], $this->autoQueue()->run());

        InstagramPost::factory()->scheduled()->create([
            'pet_id' => $this->readyPost(LostPet::class)->petable_id,
            'scheduled_for' => Carbon::parse('2026-12-07 10:00'),
        ]);

        $withVelita = $this->readyPost(LostPet::class);
        PostVelita::factory()->litFor($withVelita)->create();
        $withSupport = $this->readyPost(LostPet::class);
        PetSupport::query()->create(['user_id' => User::factory()->create()->id, 'supportable_id' => $withSupport->id, 'supportable_type' => $withSupport->getMorphClass()]);

        $queued = collect($this->autoQueue()->run())->keyBy('pet_id');

        $this->assertCount(2, $queued);
        $this->assertSame('2026-12-07 14:00', $queued[$withVelita->petable_id]->scheduled_for->format('Y-m-d H:i'));
        $this->assertSame('2026-12-08 10:00', $queued[$withSupport->petable_id]->scheduled_for->format('Y-m-d H:i'));
        $this->assertSame(InstagramScheduleOrigin::AutoLost, $queued[$withVelita->petable_id]->schedule_origin);
        $this->assertFalse($queued[$withVelita->petable_id]->schedule_pinned);
        $this->assertFalse(InstagramPost::query()->whereIn('pet_id', [$quiet->petable_id, $staleVelita->petable_id])->exists());
    }

    public function test_a_lost_case_short_of_photos_is_not_queued(): void
    {
        $post = $this->readyPost(LostPet::class, photos: 1);
        PostVelita::factory()->litFor($post)->create();

        $this->assertSame([], $this->autoQueue()->run());
    }

    public function test_an_auto_queued_case_taken_out_by_staff_never_comes_back(): void
    {
        $post = $this->readyPost(FoundPet::class, ['created_at' => now()->subHour()]);
        [$record] = $this->autoQueue()->run();

        app(InstagramSchedule::class)->remove($record);

        $this->assertSame(InstagramPostStatus::Dismissed, $record->fresh()->status);
        $this->assertSame([], $this->autoQueue()->run());
        $this->assertSame(1, InstagramPost::query()->where('pet_id', $post->petable_id)->count());
    }

    public function test_nothing_queues_itself_while_the_switches_or_the_queue_are_off(): void
    {
        $this->readyPost(FoundPet::class, ['created_at' => now()->subHour()]);
        $lost = $this->readyPost(LostPet::class);
        PostVelita::factory()->litFor($lost)->create();
        $settings = app(InstagramScheduleSettings::class);

        $settings->paused = true;
        $settings->save();
        $this->assertSame([], $this->autoQueue()->run());

        $settings->paused = false;
        $settings->autoQueueFound = false;
        $settings->autoQueueLost = false;
        $settings->save();
        $this->assertSame([], $this->autoQueue()->run());

        $settings->autoQueueLost = true;
        $settings->save();
        $queued = $this->autoQueue()->run();
        $this->assertCount(1, $queued);
        $this->assertSame($lost->petable_id, $queued[0]->pet_id);
    }

    public function test_an_auto_queued_case_no_longer_ready_when_due_is_skipped_with_the_reason(): void
    {
        $post = $this->readyPost(LostPet::class);
        PostVelita::factory()->litFor($post)->create();
        [$record] = $this->autoQueue()->run();

        $post->user->forceFill(['email_bounced_at' => now()])->save();
        $post->contact->forceFill(['email_bounced_at' => now()])->save();

        Carbon::setTestNow($record->scheduled_for->copy()->addMinute());
        $fired = app(InstagramSchedule::class)->tick();

        $this->assertSame(InstagramPostStatus::Skipped, $fired->status);
        $this->assertStringContainsString('e-mail', (string) $fired->error);
        Queue::assertNothingPushed();
    }

    public function test_an_opted_out_or_closed_case_never_queues_itself(): void
    {
        $this->readyPost(FoundPet::class, ['created_at' => now()->subHour(), 'instagram_opted_out_at' => now()]);
        $this->readyPost(FoundPet::class, ['created_at' => now()->subHour(), 'status' => PostStatus::REUNITED->value]);

        $this->assertSame([], $this->autoQueue()->run());
    }

    private function autoQueue(): InstagramAutoQueue
    {
        app()->forgetInstance(InstagramScheduleSettings::class);

        return app(InstagramAutoQueue::class);
    }

    /**
     * @template TPost of LostPet|FoundPet
     *
     * @param  class-string<TPost>  $model
     * @param  array<string, mixed>  $postAttributes
     * @param  array<string, mixed>  $petAttributes
     * @return TPost
     */
    private function readyPost(string $model, array $postAttributes = [], array $petAttributes = [], int $photos = 2): LostPet|FoundPet
    {
        $pet = Pet::factory()->create($petAttributes + [
            'name' => 'Toby',
            'species' => Species::DOG->value,
            'gender' => 'M',
            'size' => 3,
            'coat_length' => 1,
            'coat_color_1' => '#000000',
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
}
