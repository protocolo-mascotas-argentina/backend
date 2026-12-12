<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class CommunitySettings extends Settings
{
    /**
     * Invite link to the official Telegram community group. Stored as a setting
     * (not config) so admins can rotate or revoke the link without a deploy,
     * which Telegram invite links routinely require.
     */
    public string $telegramInviteUrl;

    /**
     * Invite link to the official WhatsApp group, where families chat with the
     * community and ask for help in their area. Empty hides every invitation.
     */
    public string $whatsappGroupUrl;

    public static function group(): string
    {
        return 'community';
    }
}
