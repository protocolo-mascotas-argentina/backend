<?php

namespace App\Services\Newsletter;

use Illuminate\Http\Request;

/**
 * Everything we must retain to prove a person opted in: when, from where, and
 * against which wording. Captured at the moment the box is ticked, never
 * reconstructed later.
 */
readonly class ConsentContext
{
    public function __construct(
        public string $source,
        public ?string $ip = null,
        public ?string $userAgent = null,
        public ?string $version = null,
        public ?string $text = null,
    ) {}

    public static function fromRequest(Request $request, string $source, ?string $text = null): self
    {
        return new self(
            source: $source,
            ip: $request->ip(),
            userAgent: substr((string) $request->userAgent(), 0, 255),
            version: (string) config('services.mailerlite.consent_version'),
            text: $text ?? (string) config('services.mailerlite.consent_text'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'consented_at' => now(),
            'consent_ip' => $this->ip,
            'consent_user_agent' => $this->userAgent,
            'consent_source' => $this->source,
            'consent_version' => $this->version,
            'consent_text' => $this->text,
        ];
    }
}
