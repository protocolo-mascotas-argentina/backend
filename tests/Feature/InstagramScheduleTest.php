<?php

namespace Tests\Feature;

use App\Console\Commands\InstagramPublishDueCommand;
use App\Console\Commands\InstagramScheduleCommand;
use App\Enums\InstagramPostStatus;
use App\Enums\NotificationType;
use App\Http\Controllers\Admin\InstagramScheduleController;
use App\Jobs\PublishInstagramPostJob;
use App\Models\Contact;
use App\Models\InstagramPost;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Notifications\InstagramScheduleTelegram;
use App\Services\Instagram\InstagramPetPublishing;
use App\Services\Instagram\InstagramSchedule;
use App\Settings\InstagramScheduleSettings;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(InstagramSchedule::class)]
#[CoversClass(InstagramScheduleController::class)]
#[CoversClass(InstagramPetPublishing::class)]
#[CoversClass(InstagramPublishDueCommand::class)]
#[CoversClass(InstagramScheduleCommand::class)]
class InstagramScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Http::fake();

        config([
            'media-library.disk_name' => 'public',
            'services.instagram_publishing.dry_run' => true,
            'services.telegram-bot-api.chat_id' => '-100',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));

        $settings = app(InstagramScheduleSettings::class);
        $settings->enabled = true;
        $settings->paused = false;
        $settings->pauseReason = null;
        $settings->slots = ['10:00', '14:00', '19:00'];
        $settings->dailyCap = 2;
        $settings->minGapMinutes = 30;
        $settings->save();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_cases_fill_the_posting_times_in_order_up_to_the_daily_cap(): void
    {
        $posts = [$this->readyPost(), $this->readyPost(), $this->readyPost()];

        $result = $this->schedule()->addMany(array_map(fn (LostPet $post): string => $post->petable->reference(), $posts), null);

        $this->assertSame([], $result['errors']);
        $this->assertSame(
            ['2026-12-07 10:00', '2026-12-07 14:00', '2026-12-08 10:00'],
            array_map(fn (InstagramPost $row): string => $row->scheduled_for->format('Y-m-d H:i'), $result['scheduled']),
        );
        $this->assertSame(InstagramPostStatus::Scheduled, $result['scheduled'][0]->status);
        $this->assertNull($result['scheduled'][0]->gathering_ids);
    }

    public function test_past_times_today_are_not_offered(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 13:58:00'));

        $this->assertSame('2026-12-07 19:00', $this->schedule()->nextFreeSlot()->format('Y-m-d H:i'));
    }

    public function test_review_sorts_ready_forced_blocked_missing_and_already_scheduled(): void
    {
        $ready = $this->readyPost();
        $published = $this->readyPost();
        InstagramPost::factory()->create(['pet_id' => $published->petable_id]);
        $optedOut = $this->readyPost(['instagram_opted_out_at' => now()]);
        $queued = $this->readyPost();
        InstagramPost::factory()->scheduled()->create(['pet_id' => $queued->petable_id]);

        $states = array_column($this->schedule()->review([
            $ready->petable->reference(),
            $published->petable->reference(),
            $optedOut->petable->reference(),
            'MMN 999999',
            $queued->petable->reference(),
        ]), 'state');

        $this->assertSame(['ok', 'warning', 'blocked', 'missing', 'scheduled'], $states);
    }

    public function test_a_published_case_needs_a_force_and_a_scheduled_one_never_goes_twice(): void
    {
        $published = $this->readyPost();
        InstagramPost::factory()->create(['pet_id' => $published->petable_id]);
        $reference = $published->petable->reference();

        $this->assertArrayHasKey($reference, $this->schedule()->addMany([$reference], null)['errors']);

        $row = $this->schedule()->addMany([$reference], null, [$reference])['scheduled'][0];
        $this->assertTrue($row->forced);

        $this->assertStringContainsString('ya está programado', $this->schedule()->addMany([$reference], null, [$reference])['errors'][$reference]);
    }

    public function test_the_tick_sends_one_due_case_and_respects_the_gap(): void
    {
        Queue::fake();
        $first = InstagramPost::factory()->scheduled(now()->subMinutes(10))->create(['pet_id' => $this->readyPost()->petable_id]);
        $second = InstagramPost::factory()->scheduled(now()->subMinutes(5))->create(['pet_id' => $this->readyPost()->petable_id]);

        $this->assertSame($first->id, $this->schedule()->tick()?->id);
        $this->assertSame(InstagramPostStatus::Pending, $first->fresh()->status);
        Queue::assertPushed(PublishInstagramPostJob::class, 1);

        $this->assertNull($this->schedule()->tick(), 'one on its way holds the queue');

        $first->update(['status' => InstagramPostStatus::Published, 'published_at' => now()]);
        $this->assertNull($this->schedule()->tick(), 'the gap holds the queue');

        Carbon::setTestNow(now()->addMinutes(31));
        $this->assertSame($second->id, $this->schedule()->tick()?->id);
    }

    public function test_nothing_goes_out_while_off_or_paused(): void
    {
        Queue::fake();
        InstagramPost::factory()->scheduled(now()->subMinute())->create(['pet_id' => $this->readyPost()->petable_id]);

        $this->schedule()->pause('Prueba');
        $this->assertNull($this->schedule()->tick());

        $settings = app(InstagramScheduleSettings::class);
        $settings->paused = false;
        $settings->enabled = false;
        $settings->save();
        $this->assertNull($this->schedule()->tick());

        Queue::assertNothingPushed();
    }

    public function test_a_case_closed_since_it_was_queued_is_skipped_with_the_reason(): void
    {
        Queue::fake();
        $post = $this->readyPost();
        $row = InstagramPost::factory()->scheduled(now()->subMinute())->create(['pet_id' => $post->petable_id]);
        $post->update(['status' => PostStatus::REUNITED->value]);

        $this->schedule()->tick();

        $row->refresh();
        $this->assertSame(InstagramPostStatus::Skipped, $row->status);
        $this->assertSame('El aviso ya no está activo.', $row->error);
        $this->assertTrue($row->canBeRescheduled());
        Queue::assertNothingPushed();
    }

    public function test_cases_late_by_hours_wait_for_staff_and_staff_hear_once(): void
    {
        Queue::fake();
        Notification::fake();
        $row = InstagramPost::factory()->scheduled(now()->subHours(7))->create(['pet_id' => $this->readyPost()->petable_id]);

        $this->assertNull($this->schedule()->tick());
        $this->schedule()->tick();

        $this->assertSame(InstagramPostStatus::Scheduled, $row->fresh()->status);
        Notification::assertSentOnDemandTimes(InstagramScheduleTelegram::class, 1);

        $this->schedule()->repack();
        $this->assertTrue($row->fresh()->scheduled_for->isFuture());
    }

    public function test_a_withdrawn_mention_leaves_the_caption_and_the_tags(): void
    {
        Queue::fake();
        $post = $this->readyPost([], ['instagram' => 'familia.toby']);
        $row = InstagramPost::factory()->scheduled(now()->subMinute())->create([
            'pet_id' => $post->petable_id,
            'caption' => "Buscamos a Toby.\n\nTambién podés escribirle a la familia en @familia.toby.\n\n#perroperdido",
            'photo_tag' => 'familia.toby',
            'collaborator' => 'refugio.amigo',
        ]);

        $this->schedule()->tick();

        $row->refresh();
        $this->assertSame("Buscamos a Toby.\n\n#perroperdido", $row->caption);
        $this->assertNull($row->photo_tag);
        $this->assertSame('refugio.amigo', $row->collaborator);
    }

    public function test_moving_swaps_times_and_steps_over_pinned_cases(): void
    {
        $a = InstagramPost::factory()->scheduled(Carbon::parse('2026-12-07 10:00'))->create(['pet_id' => $this->readyPost()->petable_id]);
        $pinned = InstagramPost::factory()->scheduled(Carbon::parse('2026-12-07 12:00'))->create(['pet_id' => $this->readyPost()->petable_id, 'schedule_pinned' => true]);
        $b = InstagramPost::factory()->scheduled(Carbon::parse('2026-12-07 14:00'))->create(['pet_id' => $this->readyPost()->petable_id]);

        $this->schedule()->move($b, -1);

        $this->assertSame('10:00', $b->fresh()->scheduled_for->format('H:i'));
        $this->assertSame('14:00', $a->fresh()->scheduled_for->format('H:i'));
        $this->assertSame('12:00', $pinned->fresh()->scheduled_for->format('H:i'));

        $this->expectExceptionMessage('hora fijada');
        $this->schedule()->move($pinned, 1);
    }

    public function test_three_failures_in_a_row_pause_the_queue(): void
    {
        Notification::fake();

        foreach (range(1, 3) as $i) {
            $row = InstagramPost::factory()->failed()->create(['pet_id' => $this->readyPost()->petable_id, 'scheduled_for' => now()->subMinutes(10 * $i)]);
            $this->schedule()->settled($row);
        }

        $this->assertTrue(app(InstagramScheduleSettings::class)->paused);
        Notification::assertSentOnDemandTimes(InstagramScheduleTelegram::class, 4);
    }

    public function test_a_failed_scheduled_case_goes_back_to_the_queue(): void
    {
        $row = InstagramPost::factory()->failed()->create(['pet_id' => $this->readyPost()->petable_id, 'scheduled_for' => now()->subHour()]);

        $this->schedule()->retry($row);

        $row->refresh();
        $this->assertSame(InstagramPostStatus::Scheduled, $row->status);
        $this->assertNull($row->error);
        $this->assertSame('2026-12-07 10:00', $row->scheduled_for->format('Y-m-d H:i'));
    }

    public function test_publishing_rings_the_bell_of_everyone_running_the_case(): void
    {
        $post = $this->readyPost();
        $row = InstagramPost::factory()->scheduled(now()->subMinute())->create(['pet_id' => $post->petable_id]);

        $this->schedule()->tick();

        $this->assertSame(InstagramPostStatus::Published, $row->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $post->user_id,
            'type' => InAppNotification::class,
        ]);
        $this->assertStringContainsString(NotificationType::InstagramShared->value, (string) $post->user->notifications()->first()?->getRawOriginal('data'));
    }

    public function test_staff_queue_a_batch_from_the_page(): void
    {
        $ready = $this->readyPost();
        $published = $this->readyPost();
        InstagramPost::factory()->create(['pet_id' => $published->petable_id]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.instagram.index', ['lote' => $ready->petable->reference().', '.$published->petable->reference()]))
            ->assertOk()
            ->assertSee('data-instagram-batch-review', false)
            ->assertSee('Hay que forzarlo');

        $this->actingAs($admin)
            ->post(route('admin.instagram.schedule.batch'), ['references' => [$ready->petable->reference()], 'force' => [$published->petable->reference()]])
            ->assertRedirect(route('admin.instagram.index').'#programadas');

        $this->assertDatabaseHas('instagram_posts', ['pet_id' => $ready->petable_id, 'status' => InstagramPostStatus::Scheduled->value, 'user_id' => $admin->id]);
        $this->assertDatabaseMissing('instagram_posts', ['pet_id' => $published->petable_id, 'status' => InstagramPostStatus::Scheduled->value]);

        $this->actingAs($admin)
            ->get(route('admin.instagram.index'))
            ->assertOk()
            ->assertSee('data-instagram-queue-row', false)
            ->assertSee($ready->petable->reference());
    }

    public function test_staff_schedule_one_from_the_preview_at_a_pinned_time_and_edit_it(): void
    {
        $post = $this->readyPost();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.instagram.store'), [
            'reference' => $post->petable->reference(),
            'caption' => 'Buscamos a Toby.',
            'schedule' => 1,
            'scheduled_at' => '2026-12-09T11:30',
            'gatherings_auto' => 1,
        ])->assertRedirect(route('admin.instagram.index').'#programadas');

        $row = InstagramPost::query()->where('pet_id', $post->petable_id)->firstOrFail();
        $this->assertSame('2026-12-09 11:30', $row->scheduled_for->format('Y-m-d H:i'));
        $this->assertTrue($row->schedule_pinned);
        $this->assertNull($row->gathering_ids);

        $this->actingAs($admin)
            ->get(route('admin.instagram.index', ['referencia' => $post->petable->reference(), 'programada' => $row->id]))
            ->assertOk()
            ->assertSee('Editando la publicación programada')
            ->assertSee('Buscamos a Toby.');

        $this->actingAs($admin)->post(route('admin.instagram.schedule.update', $row), [
            'reference' => $post->petable->reference(),
            'caption' => 'Texto nuevo.',
        ])->assertRedirect();

        $this->assertSame('Texto nuevo.', $row->fresh()->caption);
        $this->assertSame([], $row->fresh()->gathering_ids);

        $this->actingAs($admin)->delete(route('admin.instagram.schedule.destroy', $row))->assertRedirect();
        $this->assertModelMissing($row);
    }

    public function test_staff_change_the_posting_times(): void
    {
        $this->actingAs($this->admin())->post(route('admin.instagram.schedule.settings'), [
            'enabled' => 1,
            'paused' => 0,
            'slots' => '20:00, 09:30',
            'daily_cap' => 4,
            'min_gap_minutes' => 45,
            'auto_queue_found' => 1,
            'auto_queue_lost' => 0,
            'found_delay_minutes' => 20,
            'found_daily_cap' => 6,
        ])->assertRedirect();

        $settings = app(InstagramScheduleSettings::class)->refresh();
        $this->assertSame(['09:30', '20:00'], $settings->slots);
        $this->assertSame(4, $settings->dailyCap);
        $this->assertTrue($settings->autoQueueFound);
        $this->assertFalse($settings->autoQueueLost);
        $this->assertSame(20, $settings->foundDelayMinutes);
        $this->assertSame(6, $settings->foundDailyCap);

        $this->actingAs($this->admin())->post(route('admin.instagram.schedule.settings'), [
            'slots' => '25:00',
            'daily_cap' => 4,
            'min_gap_minutes' => 45,
            'found_delay_minutes' => 30,
            'found_daily_cap' => 5,
        ])->assertSessionHasErrors('slot_list.0');
    }

    public function test_the_queue_needs_system_permission(): void
    {
        $row = InstagramPost::factory()->scheduled()->create(['pet_id' => $this->readyPost()->petable_id]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.instagram.schedule.batch'), ['references' => ['MMN 1']])->assertForbidden();
        $this->actingAs($user)->post(route('admin.instagram.schedule.now', $row))->assertForbidden();
        $this->actingAs($user)->delete(route('admin.instagram.schedule.destroy', $row))->assertForbidden();
    }

    public function test_the_console_queues_cases_and_the_tick_command_runs(): void
    {
        Queue::fake();
        $post = $this->readyPost();

        $this->artisan('app:instagram-schedule', ['references' => [$post->petable->reference()]])
            ->expectsOutputToContain('07/12/2026 10:00')
            ->assertSuccessful();

        $this->assertSame(1, InstagramPost::query()->scheduled()->count());

        Carbon::setTestNow(Carbon::parse('2026-12-07 10:01'));
        $this->artisan('app:instagram-publish-due')->expectsOutputToContain('En cola')->assertSuccessful();
        Queue::assertPushed(PublishInstagramPostJob::class);
    }

    private function schedule(): InstagramSchedule
    {
        return app(InstagramSchedule::class);
    }

    /**
     * @param  array<string, mixed>  $postAttributes
     * @param  array<string, mixed>  $contactAttributes
     */
    private function readyPost(array $postAttributes = [], array $contactAttributes = []): LostPet
    {
        $pet = Pet::factory()->create([
            'name' => 'Toby',
            'species' => Species::DOG->value,
            'gender' => 'M',
            'size' => 3,
            'coat_length' => 1,
            'coat_color_1' => '#000000',
            'description' => 'Es muy bueno y miedoso, se escapó por un portón abierto durante la tormenta.',
        ]);

        $this->attachPhoto($pet);

        $user = User::factory()->create(['last_seen' => now()]);

        return LostPet::factory()->create($postAttributes + [
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $user->id,
            'contact_id' => Contact::factory()->create($contactAttributes + ['user_id' => $user->id])->id,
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
