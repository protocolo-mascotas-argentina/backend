<?php

namespace App\Rules;

use App\Services\Links\LinkSafetyService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts only urls we could actually publish: http(s), a real host, no
 * credentials hidden in the authority, and not a url shortener.
 */
class SafeExternalUrl implements ValidationRule
{
    public function __construct(private ?LinkSafetyService $safety = null)
    {
        $this->safety ??= app(LinkSafetyService::class);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value)) {
            $fail('El enlace no es válido.');

            return;
        }

        $normalized = $this->safety->normalize($value);

        if ($normalized === null) {
            $fail('El enlace no es válido. Tiene que empezar con http:// o https:// y apuntar a un sitio real.');

            return;
        }

        if ($this->safety->isBlocked($normalized)) {
            $fail('No aceptamos acortadores de enlaces: pegá el enlace original completo.');
        }
    }
}
