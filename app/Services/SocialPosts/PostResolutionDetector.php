<?php

namespace App\Services\SocialPosts;

use Illuminate\Support\Str;

/**
 * Tells whether a social media post says its case is over (the pet is home,
 * was adopted, the family was found), so the extension does not spend AI
 * credits searching for it. Plain phrases, no AI: it runs before anything is
 * charged, and a miss only means the person is asked to search anyway.
 */
class PostResolutionDetector
{
    /**
     * Patterns over lowercase text without accents.
     *
     * @var array<int, string>
     */
    private const PATTERNS = [
        '/\bya tiene (un )?(nuevo )?hogar\b/',
        '/\btiene (un )?(nuevo hogar|hogar nuevo)\b/',
        '/\b(ya )?fue adoptad[oa]\b/',
        '/\bya (esta|se fue|volvio) (en|a|con) (su )?(casa|familia|hogar|duen[oa]s?)\b/',
        '/\bvolvio a (su )?(casa|hogar)\b/',
        '/\bya aparecio\b/',
        '/\baparecio,? gracias\b/',
        '/\b(se )?reencontr(o|aron|amos|ado|ada)\b/',
        '/\breencuentro\b/',
        '/\bya (lo|la) encontr(amos|aron|e)\b/',
        '/\bencontr(o|amos|aron) a su (familia|duen[oa])\b/',
        '/\b(caso )?resuelto\b/',
    ];

    /**
     * The phrase that gave it away, or null when the post reads as open.
     */
    public function detect(?string $text): ?string
    {
        $normalized = Str::lower(Str::ascii((string) $text));

        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $normalized, $match) === 1) {
                return trim($match[0]);
            }
        }

        return null;
    }
}
