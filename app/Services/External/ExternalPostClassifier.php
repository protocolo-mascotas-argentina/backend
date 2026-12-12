<?php

namespace App\Services\External;

use App\Ai\Agents\InstagramPostClassifierAgent;
use App\Enums\AiUsageContext;
use App\Models\ExternalPost;
use App\Services\Ai\AiUsageRecorder;
use App\Utils\Instagram\InstagramHandle;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Runs the {@see InstagramPostClassifierAgent} over an imported post's caption
 * and comments to determine its type and pet attributes. Returns a normalized
 * array consumed by {@see ExternalPostPayloadMapper}.
 */
class ExternalPostClassifier
{
    public function __construct(private AiUsageRecorder $usageRecorder)
    {
        //
    }

    /**
     * @return array<string, mixed>
     */
    public function classify(ExternalPost $post): array
    {
        $response = (new InstagramPostClassifierAgent($this->systemPrompt()))
            ->prompt($this->userPrompt($post));

        $this->usageRecorder->record(AiUsageContext::InstagramImport, $response, $post);

        return $this->normalize($response->toArray());
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        Sos un asistente experto en clasificar publicaciones de Instagram de cuentas
        argentinas dedicadas a mascotas perdidas y encontradas. A partir del texto de
        la publicación y sus comentarios, determinás si se trata de una mascota
        perdida (LOST), encontrada y en resguardo (FOUND), avistada sin retención
        (SEEN), o si no corresponde a ninguna (UNKNOWN). Extraés los atributos físicos
        y contextuales de la mascota con precisión. No inventás datos: si algo no está
        presente ni es deducible, devolvés cadena vacía o UNKNOWN. Respondés siempre en
        el esquema estructurado solicitado, en español rioplatense.
        PROMPT;
    }

    private function userPrompt(ExternalPost $post): string
    {
        $raw = $post->raw ?? [];

        $caption = (string) Arr::get($raw, 'caption', '');
        $handle = $post->handle ?? (string) Arr::get($raw, 'ownerUsername', '');
        $timestamp = (string) Arr::get($raw, 'timestamp', '');

        $maxComments = (int) config('biz.external_import.max_comments', 20);
        $comments = collect(Arr::get($raw, 'latestComments', []))
            ->take($maxComments)
            ->map(fn ($comment) => trim((string) Arr::get((array) $comment, 'text', '')))
            ->filter()
            ->implode("\n- ");

        $commentsBlock = $comments !== '' ? "Comentarios:\n- {$comments}" : 'Comentarios: (ninguno)';

        return <<<PROMPT
        Cuenta: @{$handle}
        Fecha de publicación: {$timestamp}

        Descripción de la publicación:
        {$caption}

        {$commentsBlock}
        PROMPT;
    }

    /**
     * Keeps only the digits of a phone number, preserving a leading international
     * prefix, and discards anything too short to be a real number.
     */
    private function sanitizePhone(string $phone): string
    {
        $trimmed = trim($phone);

        if ($trimmed === '') {
            return '';
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if (strlen($digits) < 6) {
            return '';
        }

        return $hasPlus ? '+'.$digits : $digits;
    }

    /**
     * Normalizes an Instagram handle: drops a leading "@" or profile URL prefix
     * and keeps only characters valid in a username.
     */
    private function sanitizeHandle(string $handle): string
    {
        return InstagramHandle::normalize($handle) ?? '';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        return [
            'is_pet_post' => (bool) ($data['is_pet_post'] ?? false),
            'post_type' => Str::upper(trim((string) ($data['post_type'] ?? 'UNKNOWN'))),
            'species' => Str::upper(trim((string) ($data['species'] ?? 'UNKNOWN'))),
            'gender' => Str::upper(trim((string) ($data['gender'] ?? 'UNKNOWN'))),
            'pet_name' => trim((string) ($data['pet_name'] ?? '')),
            'breed' => trim((string) ($data['breed'] ?? '')),
            'size' => Str::upper(trim((string) ($data['size'] ?? 'UNKNOWN'))),
            'colors' => array_values(array_filter(array_map(
                fn ($color) => trim((string) $color),
                (array) ($data['colors'] ?? [])
            ))),
            'location_state' => trim((string) ($data['location_state'] ?? '')),
            'location_city' => trim((string) ($data['location_city'] ?? '')),
            'location_zone' => trim((string) ($data['location_zone'] ?? '')),
            'event_date' => trim((string) ($data['event_date'] ?? '')),
            'contact_phone' => $this->sanitizePhone((string) ($data['contact_phone'] ?? '')),
            'contact_instagram' => $this->sanitizeHandle((string) ($data['contact_instagram'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
            'confidence' => (int) ($data['confidence'] ?? 0),
        ];
    }
}
