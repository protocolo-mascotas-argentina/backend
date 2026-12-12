<?php

namespace App\Services\Intake;

use App\Models\UserIntake;
use App\Notifications\BusinessIntakeTelegram;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Tells the business Telegram chat when an account says it is a veterinaria,
 * pet shop, refugio or ONG, while the lead is warm.
 */
class BusinessIntakeAnnouncer
{
    public function announce(UserIntake $intake): void
    {
        $chatId = config('services.telegram-bot-api.business_chat_id')
            ?: config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)->notify(new BusinessIntakeTelegram($intake));
        } catch (Throwable $e) {
            Log::error('Failed to announce a business intake.', [
                'user_intake_id' => $intake->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
