<?php

namespace App\Services\QuickSearch;

/**
 * Strips the contact details people paste into a search box or a post: phone
 * numbers, emails and street numbers. Runs before text reaches a model
 * provider and before it is stored.
 */
class PiiRedactor
{
    public const HIDDEN_CONTACT = '[contacto oculto]';

    public function redact(string $text): string
    {
        $text = preg_replace('/[\w.+-]+@[\w-]+(\.[\w-]+)+/u', '[email]', $text) ?? $text;

        $text = preg_replace_callback(
            '/\+?\d[\d\s().-]{5,}\d/u',
            fn (array $match): string => preg_match_all('/\d/', $match[0]) >= 8 ? '[teléfono]' : $match[0],
            $text
        ) ?? $text;

        $text = preg_replace(
            '/\b(\p{Lu}[\p{L}.]+(?:\s+\p{L}[\p{L}.]*){0,3})\s+(?:al\s+|n[°º]\s*)?\d{3,5}\b/u',
            '$1 [número]',
            $text
        ) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * Free text shown to the outside world (public API, MCP, JSON-LD, partner
     * documents) with every way to reach someone hidden: emails, links, social
     * handles and phone numbers. Line breaks and street names stay, so the text
     * still reads as written.
     */
    public function hideContact(string $text): string
    {
        $hidden = self::HIDDEN_CONTACT;

        $text = preg_replace('/[\w.+-]+@[\w-]+(\.[\w-]+)+/u', $hidden, $text) ?? $text;
        $text = preg_replace('~\b(?:https?://|www\.)\S+|\b(?:wa\.me|bit\.ly|t\.me|instagram\.com|facebook\.com|fb\.com)/\S*~iu', $hidden, $text) ?? $text;
        $text = preg_replace('/(?<![\w.@])@[\p{L}\d_.]{2,30}/u', $hidden, $text) ?? $text;

        $dates = [];
        $text = preg_replace_callback(
            '/\b(?:\d{4}-\d{2}-\d{2}|\d{1,2}[\/.-]\d{1,2}[\/.-]\d{2,4})\b/u',
            function (array $match) use (&$dates): string {
                $dates[] = $match[0];

                return "\u{E000}".(count($dates) - 1)."\u{E000}";
            },
            $text
        ) ?? $text;

        $text = preg_replace_callback(
            '/\+?\d[\d \t().-]{5,}\d/u',
            fn (array $match): string => preg_match_all('/\d/', $match[0]) >= 8 ? $hidden : $match[0],
            $text
        ) ?? $text;

        return preg_replace_callback("/\u{E000}(\d+)\u{E000}/u", fn (array $match): string => $dates[(int) $match[1]], $text) ?? $text;
    }

    /**
     * A place label safe to keep: no digits at all.
     */
    public function place(?string $place): ?string
    {
        if ($place === null) {
            return null;
        }

        $clean = trim(preg_replace(['/\d+/', '/\s+/'], ['', ' '], $place) ?? '', ' ,');

        return $clean === '' ? null : mb_substr($clean, 0, 120);
    }
}
