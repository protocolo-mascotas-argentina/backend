<?php

namespace Tests\Feature;

use App\Console\Commands\Background\SendWeeklyPrayers;
use App\Models\LostPet;
use App\Notifications\WeeklyPrayersBroadcast;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SendWeeklyPrayers::class)]
class SendWeeklyPrayersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram-bot-api.channel_chat_id' => '-1000000000']);
    }

    public function test_it_broadcasts_prayers_for_opted_in_active_pets(): void
    {
        Notification::fake();

        LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'prayers_optin' => true,
        ]);

        $this->artisan('app:send-weekly-prayers')->assertSuccessful();

        Notification::assertSentOnDemand(
            WeeklyPrayersBroadcast::class,
            function (WeeklyPrayersBroadcast $notification, array $channels, object $notifiable): bool {
                return in_array('telegram', $channels)
                    && $notifiable->routeNotificationFor('telegram') === '-1000000000'
                    && str_contains($notification->prayersText, 'Oración de los domingos');
            }
        );
    }

    public function test_it_skips_when_no_pets_opted_in(): void
    {
        Notification::fake();

        LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'prayers_optin' => false,
        ]);

        $this->artisan('app:send-weekly-prayers')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_it_skips_when_no_channel_configured(): void
    {
        config(['services.telegram-bot-api.channel_chat_id' => null]);
        Notification::fake();

        LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'prayers_optin' => true,
        ]);

        $this->artisan('app:send-weekly-prayers')->assertSuccessful();

        Notification::assertNothingSent();
    }
}
