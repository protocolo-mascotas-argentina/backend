<?php

namespace App\Utils\Enums;

/**
 * Destination an external post link points at. Derived from the url host, never
 * from user input, so the label shown next to a link cannot lie about where it
 * actually goes.
 */
enum LinkPlatform: string
{
    case FACEBOOK = 'F';
    case INSTAGRAM = 'I';
    case WHATSAPP = 'W';
    case TELEGRAM = 'T';
    case TIKTOK = 'K';
    case TWITTER = 'X';
    case YOUTUBE = 'Y';
    case OWN_SITE = 'M';
    case WEB = 'O';

    public function label(): string
    {
        return match ($this) {
            self::FACEBOOK => 'Facebook',
            self::INSTAGRAM => 'Instagram',
            self::WHATSAPP => 'WhatsApp',
            self::TELEGRAM => 'Telegram',
            self::TIKTOK => 'TikTok',
            self::TWITTER => 'X (Twitter)',
            self::YOUTUBE => 'YouTube',
            self::OWN_SITE => 'Misión Mascota',
            self::WEB => 'Sitio web',
        };
    }

    /**
     * Hosts that identify each platform. Matching is host-or-subdomain, so
     * `m.facebook.com` resolves but `facebook.com.evil.net` does not.
     *
     * @return array<int, string>
     */
    public function hosts(): array
    {
        return match ($this) {
            self::FACEBOOK => ['facebook.com', 'fb.com', 'fb.me', 'fb.watch'],
            self::INSTAGRAM => ['instagram.com', 'instagr.am'],
            self::WHATSAPP => ['whatsapp.com', 'wa.me'],
            self::TELEGRAM => ['t.me', 'telegram.me', 'telegram.org'],
            self::TIKTOK => ['tiktok.com'],
            self::TWITTER => ['twitter.com', 'x.com'],
            self::YOUTUBE => ['youtube.com', 'youtu.be'],
            self::OWN_SITE => (array) config('biz.own_hosts'),
            self::WEB => [],
        };
    }

    public static function fromUrl(string $url): self
    {
        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = rtrim($host, '.');

        if ($host === '') {
            return self::WEB;
        }

        foreach (self::cases() as $platform) {
            foreach ($platform->hosts() as $candidate) {
                if ($host === $candidate || str_ends_with($host, '.'.$candidate)) {
                    return $platform;
                }
            }
        }

        return self::WEB;
    }
}
