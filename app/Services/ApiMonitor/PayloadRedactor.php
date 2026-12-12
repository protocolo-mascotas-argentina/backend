<?php

namespace App\Services\ApiMonitor;

/**
 * Hides secrets and contact details from what the API request log keeps:
 * values under sensitive keys are replaced whole, and emails or phone numbers
 * written inside any other string are masked.
 */
class PayloadRedactor
{
    public const HIDDEN = '[oculto]';

    /**
     * Key fragments whose values are never stored (compared lowercased).
     */
    private const array SENSITIVE_KEYS = [
        'password',
        'token',
        'secret',
        'authorization',
        'signature',
        'api_key',
        'apikey',
        'cookie',
        'email',
        'phone',
        'telefono',
        'teléfono',
        'whatsapp',
        'celular',
    ];

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public function redact(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitive($key)) {
                $clean[$key] = self::HIDDEN;

                continue;
            }

            $clean[$key] = match (true) {
                is_array($value) => $this->redact($value),
                is_string($value) => $this->maskText($value),
                default => $value,
            };
        }

        return $clean;
    }

    public function isSensitive(string $key): bool
    {
        $key = mb_strtolower($key);

        foreach (self::SENSITIVE_KEYS as $fragment) {
            if (str_contains($key, $fragment)) {
                return true;
            }
        }

        return false;
    }

    private function maskText(string $text): string
    {
        $text = preg_replace('/[\w.+-]+@[\w-]+(\.[\w-]+)+/u', self::HIDDEN, $text) ?? $text;

        return preg_replace_callback(
            '/\+?\d[\d \t().-]{5,}\d/u',
            fn (array $match): string => preg_match_all('/\d/', $match[0]) >= 8 ? self::HIDDEN : $match[0],
            $text
        ) ?? $text;
    }
}
