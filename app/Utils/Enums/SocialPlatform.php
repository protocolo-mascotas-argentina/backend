<?php

namespace App\Utils\Enums;

enum SocialPlatform: string
{
    case FACEBOOK = 'F';
    case WHATSAPP = 'W';
    case TELEGRAM = 'T';
    case INSTAGRAM = 'I';

    public function label(): string
    {
        return match ($this) {
            self::FACEBOOK => 'Facebook',
            self::WHATSAPP => 'WhatsApp',
            self::TELEGRAM => 'Telegram',
            self::INSTAGRAM => 'Instagram',
        };
    }

    /**
     * Guess the platform a group url belongs to.
     */
    public static function fromUrl(string $url): ?self
    {
        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));

        return match (true) {
            str_contains($host, 'facebook.com') || str_contains($host, 'fb.com') || str_contains($host, 'fb.me') => self::FACEBOOK,
            str_contains($host, 'whatsapp.com') => self::WHATSAPP,
            str_contains($host, 't.me') || str_contains($host, 'telegram.me') => self::TELEGRAM,
            str_contains($host, 'instagram.com') => self::INSTAGRAM,
            default => null,
        };
    }
}
