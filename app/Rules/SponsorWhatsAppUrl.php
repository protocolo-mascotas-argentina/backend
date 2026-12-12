<?php

namespace App\Rules;

use App\Services\Sponsors\SponsorDestinationSanitizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SponsorWhatsAppUrl implements ValidationRule
{
    public function __construct(private ?SponsorDestinationSanitizer $sanitizer = null)
    {
        $this->sanitizer ??= app(SponsorDestinationSanitizer::class);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || $this->sanitizer->normalizeWhatsApp($value) === null) {
            $fail(__('sponsors.validation.whatsapp_url_required'));
        }
    }
}
