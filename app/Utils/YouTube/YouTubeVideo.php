<?php

namespace App\Utils\YouTube;

use Stringable;

/**
 * A YouTube video referenced by a journey step, parsed once from whatever the
 * team pasted into the admin: a watch link, a share link, a Shorts link, an
 * embed link, or the bare id.
 *
 * Only the id and an optional start offset are kept, so the URLs the platform
 * renders are always ones it built itself rather than arbitrary text stored in
 * the database.
 */
class YouTubeVideo implements Stringable
{
    /**
     * YouTube ids are eleven characters of the URL-safe alphabet.
     */
    private const ID_PATTERN = '[A-Za-z0-9_-]{11}';

    private function __construct(
        public readonly string $id,
        public readonly ?int $startsAt = null,
    ) {}

    /**
     * Null when the input is not something we can turn into a playable video.
     */
    public static function tryFrom(?string $input): ?self
    {
        $input = trim((string) $input);

        if ($input === '') {
            return null;
        }

        $id = self::extractId($input);

        return $id === null ? null : new self($id, self::extractStart($input));
    }

    /**
     * Where the step's button sends someone: the canonical watch page.
     */
    public function watchUrl(): string
    {
        $url = "https://www.youtube.com/watch?v={$this->id}";

        return $this->startsAt === null ? $url : $url."&t={$this->startsAt}";
    }

    /**
     * Player source for the on-page embed. Uses the no-cookie host so a family
     * reading their journey is not tracked by a third party for it.
     */
    public function embedUrl(): string
    {
        $url = "https://www.youtube-nocookie.com/embed/{$this->id}?rel=0";

        return $this->startsAt === null ? $url : $url."&start={$this->startsAt}";
    }

    /**
     * Still image, for places that cannot run a player — the reminder email.
     */
    public function thumbnailUrl(): string
    {
        return "https://i.ytimg.com/vi/{$this->id}/hqdefault.jpg";
    }

    public function __toString(): string
    {
        return $this->watchUrl();
    }

    private static function extractId(string $input): ?string
    {
        if (preg_match('~^'.self::ID_PATTERN.'$~', $input) === 1) {
            return $input;
        }

        $host = strtolower((string) parse_url($input, PHP_URL_HOST));

        if ($host === '' || ! self::isYouTubeHost($host)) {
            return null;
        }

        parse_str((string) parse_url($input, PHP_URL_QUERY), $query);

        if (isset($query['v']) && preg_match('~^'.self::ID_PATTERN.'$~', (string) $query['v']) === 1) {
            return (string) $query['v'];
        }

        $path = trim((string) parse_url($input, PHP_URL_PATH), '/');

        // youtu.be/ID, youtube.com/embed/ID, /shorts/ID, /live/ID and /v/ID.
        if (preg_match('~(?:^|^(?:embed|shorts|live|v)/)('.self::ID_PATTERN.')$~', $path, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private static function isYouTubeHost(string $host): bool
    {
        $host = preg_replace('~^www\.~', '', $host) ?? $host;

        return in_array($host, [
            'youtube.com',
            'm.youtube.com',
            'youtu.be',
            'youtube-nocookie.com',
        ], true);
    }

    private static function extractStart(string $input): ?int
    {
        parse_str((string) parse_url($input, PHP_URL_QUERY), $query);

        $start = $query['t'] ?? $query['start'] ?? null;

        if ($start === null) {
            return null;
        }

        // Share links write offsets as "90s" or "1m30s"; the API wants seconds.
        if (preg_match('~^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s?)?$~', (string) $start, $parts) !== 1) {
            return null;
        }

        $seconds = ((int) ($parts[1] ?? 0)) * 3600
            + ((int) ($parts[2] ?? 0)) * 60
            + ((int) ($parts[3] ?? 0));

        return $seconds > 0 ? $seconds : null;
    }
}
