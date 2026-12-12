<?php

namespace App\Actions;

use App\Ai\Agents\PosterArtAgent;
use App\Enums\PosterTemplate;
use App\Models\PosterImage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Renders a fully AI-generated poster.
 *
 * The pet photo and the Misión Mascota logo are handed to the image model as
 * reference attachments ({@see PosterArtAgent}) and the model composes the
 * whole poster, instructed to keep both as intact as possible. The returned
 * artwork is only fit to the target canvas sizes — nothing is overlaid.
 *
 * If the image model fails, this throws so the caller can fall back to the
 * deterministic {@see GeneratePoster}.
 */
class GenerateAiPoster
{
    private const SQUARE_W = 1080;

    private const SQUARE_H = 1080;

    private const VERTICAL_W = 1080;

    // 2:3 matches the image model's native portrait output, so the vertical
    // fills its frame with no side crop and no top/bottom padding.
    private const VERTICAL_H = 1620;

    private string $logoPath;

    public function __construct(private PosterArtAgent $artAgent)
    {
        $this->logoPath = public_path('img/logo/misionmascota-logo-poster.png');
    }

    /**
     * @param  array<int, string>  $photoPaths  absolute filesystem paths to source photos (1+)
     * @param  array<string, mixed>  $fields
     */
    public function execute(PosterTemplate $template, array $photoPaths, array $fields, ?User $user = null, ?string $submissionUuid = null, ?string $caseKey = null): PosterImage
    {
        $photoPaths = array_values(array_filter($photoPaths, fn ($p) => file_exists($p)));
        if ($photoPaths === []) {
            throw new \RuntimeException('AI poster requires at least one photo to compose from.');
        }

        $square = $this->render($template, $photoPaths, $fields, self::SQUARE_W, self::SQUARE_H, '1:1');
        // '2:3' is the portrait aspect accepted by every provider (Gemini + OpenAI gpt-image).
        $vertical = $this->render($template, $photoPaths, $fields, self::VERTICAL_W, self::VERTICAL_H, '2:3');

        $folder = $user?->id ? "user-{$user->id}" : 'guest';
        $base = 'posters/'.$folder.'/'.(string) Str::uuid();

        Storage::disk('public')->put("{$base}/square.jpg", (string) $square->encode(new JpegEncoder(quality: 88)));
        Storage::disk('public')->put("{$base}/vertical.jpg", (string) $vertical->encode(new JpegEncoder(quality: 88)));

        $originalPhotoPath = null;
        if (file_exists($photoPaths[0])) {
            $originalPhotoPath = "{$base}/original.jpg";
            $originalImage = Image::decodePath($photoPaths[0])->orient();
            Storage::disk('public')->put($originalPhotoPath, (string) $originalImage->encode(new JpegEncoder(quality: 92)));
        }

        return PosterImage::create([
            'user_id' => $user?->id,
            'submission_uuid' => $submissionUuid,
            'case_key' => $caseKey,
            'template' => $template->value,
            'payload' => $this->sanitizePayload($fields),
            'square_path' => "{$base}/square.jpg",
            'vertical_path' => "{$base}/vertical.jpg",
            'original_photo_path' => $originalPhotoPath,
            'disk' => 'public',
        ]);
    }

    /**
     * @param  array<int, string>  $photoPaths
     * @param  array<string, mixed>  $fields
     */
    private function render(PosterTemplate $template, array $photoPaths, array $fields, int $width, int $height, string $aspect): ImageInterface
    {
        $response = $this->artAgent->generate($template, $aspect, $photoPaths, $this->logoPath, $fields);

        return Image::decode($response->firstImage()->content())->cover($width, $height);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $fields): array
    {
        $keys = ['name', 'zone', 'province', 'date', 'phone', 'instagram', 'mmn', 'reward', 'description', 'gender'];
        $out = [];
        foreach ($keys as $key) {
            $value = $fields[$key] ?? null;
            $out[$key] = is_string($value) ? mb_substr(trim($value), 0, 255) : (is_numeric($value) ? (string) $value : null);
        }

        $out['engine'] = 'ai';
        $out['ai_model'] = $this->artAgent->model();
        $out['ai_prompt_version'] = $this->artAgent->promptVersion();

        return $out;
    }
}
