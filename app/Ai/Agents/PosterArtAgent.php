<?php

namespace App\Ai\Agents;

use App\Enums\AiUsageContext;
use App\Enums\PosterTemplate;
use App\Models\AiUsage;
use App\Services\Ai\AiCostCalculator;
use Carbon\Carbon;
use Laravel\Ai\Files\Image as AiImageFile;
use Laravel\Ai\Image;
use Laravel\Ai\Responses\ImageResponse;

/**
 * Generates a complete AI pet poster.
 *
 * The pet photo and the Misión Mascota logo are sent to the image model as
 * reference attachments (OpenAI image-edit endpoint), and the model is
 * instructed to compose the whole poster while keeping the attached photo and
 * logo as intact as possible. The case details are passed as text to be
 * rendered on the poster.
 *
 * The prompt is fixed and versioned so posters stay visually consistent over
 * time; bump {@see self::PROMPT_VERSION} when the house style changes.
 */
class PosterArtAgent
{
    public const PROMPT_VERSION = 'v4';

    public function __construct(private AiCostCalculator $calculator) {}

    /**
     * @param  array<int, string>  $photoPaths  local filesystem paths to the pet photo(s)
     * @param  string  $logoPath  local filesystem path to the Misión Mascota logo
     * @param  array<string, mixed>  $fields
     * @param  string  $aspect  aspect ratio understood by the image provider, e.g. "1:1" or "2:3"
     */
    public function generate(PosterTemplate $template, string $aspect, array $photoPaths, string $logoPath, array $fields): ImageResponse
    {
        $attachments = [];
        foreach (array_slice(array_values(array_filter($photoPaths, fn ($p) => file_exists($p))), 0, 2) as $photoPath) {
            $attachments[] = AiImageFile::fromPath($photoPath);
        }
        $attachments[] = AiImageFile::fromPath($logoPath);

        $response = Image::of($this->promptFor($template, $fields))
            ->attachments($attachments)
            ->size($aspect)
            ->timeout($this->timeout())
            ->generate($this->provider(), $this->model());

        $this->recordUsage($response);

        return $response;
    }

    public function promptVersion(): string
    {
        return self::PROMPT_VERSION;
    }

    public function provider(): string
    {
        return (string) config('biz.poster_studio.ai_image_provider', 'gemini');
    }

    public function model(): string
    {
        return (string) config('biz.poster_studio.ai_image_model', 'gemini-2.5-flash-image');
    }

    public function timeout(): int
    {
        return (int) config('biz.poster_studio.ai_image_timeout', 120);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function promptFor(PosterTemplate $template, array $fields): string
    {
        $palette = $template->palette();
        $mood = match ($template) {
            PosterTemplate::Lost => 'búsqueda urgente pero esperanzadora de una mascota perdida',
            PosterTemplate::Found => 'reencuentro de una mascota encontrada con su familia',
            PosterTemplate::Seen => 'aviso comunitario del avistaje de una mascota',
        };

        $data = $this->dataBlock($template, $fields);

        return <<<PROMPT
        Componé un AFICHE COMPLETO y profesional de mascotas para la comunidad en Argentina, temática de {$mood}.

        IMÁGENES ADJUNTAS (usalas, no las inventes):
        - La PRIMERA imagen adjunta es la FOTO de la mascota. Reproducila de la forma más fiel e intacta posible: NO cambies su cara, colores, manchas, raza ni proporciones; que quede perfectamente reconocible, nítida y sin distorsión. Ubicala como elemento principal y grande del afiche.
        - La ÚLTIMA imagen adjunta es el LOGO de "Misión Mascota". Colocalo intacto en una esquina superior: NO lo recolorees, deformes, recortes ni le agregues efectos.

        ESTILO: afiche callejero argentino, prolijo, moderno, alto contraste, listo para imprimir y para redes. Color principal del diseño: {$palette['primary']}. Composición vertical equilibrada.

        DETALLE ARGENTINO: incluí UN solo detalle pequeño, limpio y discreto que identifique al afiche como de Argentina: una escarapela (cockade celeste-blanco-celeste) o una cintita/banderita argentina, en una esquina o junto al título. Que sea chico y elegante, sin tapar la foto, el logo ni los textos, y sin repetirlo.

        TÍTULO principal bien grande: "{$template->posterBanner()}".
        Subtítulo: "{$template->posterSubtitle()}".

        TEXTOS EXACTOS a renderizar (copialos TAL CUAL, sin cambiar dígitos, nombres ni ortografía; no agregues datos que no estén acá):
        {$data}

        SEÑAS PARTICULARES: si el bloque de datos incluye "Señas particulares", mostralas de forma clara y destacada (por ejemplo como una lista breve o un recuadro), porque son clave para reconocer a la mascota. Resumilas si son muy largas, sin inventar rasgos que no figuren.

        Español rioplatense. No agregues marcas de agua ajenas ni otro logo. No inventes teléfonos, nombres ni fechas.
        PROMPT;
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function dataBlock(PosterTemplate $template, array $fields): string
    {
        $lines = [];

        $name = trim((string) ($fields['name'] ?? ''));
        if ($name !== '' && $template === PosterTemplate::Lost) {
            $lines[] = 'Nombre: '.$name;
        }

        $gender = match ((string) ($fields['gender'] ?? '')) {
            'M' => 'Macho',
            'F' => 'Hembra',
            default => '',
        };
        if ($gender !== '') {
            $lines[] = 'Sexo: '.$gender;
        }

        $features = $this->distinctiveFeatures($fields);
        if ($features !== '') {
            $lines[] = 'Señas particulares: '.$features;
        }

        $zone = trim((string) ($fields['zone'] ?? ''));
        $province = trim((string) ($fields['province'] ?? ''));
        $place = trim($zone.($zone !== '' && $province !== '' ? ', ' : '').$province);
        if ($place !== '') {
            $lines[] = 'Zona: '.$place;
        }

        $date = $this->formatDate(trim((string) ($fields['date'] ?? '')));
        if ($date !== '') {
            $lines[] = $template->dateLabel().': '.$date;
        }

        $phone = trim((string) ($fields['phone'] ?? ''));
        if ($phone !== '') {
            $lines[] = 'Teléfono de contacto: '.$phone;
        }

        $reward = trim((string) ($fields['reward'] ?? ''));
        if ($reward !== '' && $template->allowsReward()) {
            $lines[] = 'Recompensa: '.$reward;
        }

        $mmn = trim((string) ($fields['mmn'] ?? ''));
        if ($mmn !== '') {
            $lines[] = 'Nº de caso: MMN '.$mmn;
        }

        $lines[] = 'Sitio: '.config('biz.site_host');

        return implode("\n", array_map(fn (string $l): string => '- '.$l, $lines));
    }

    /**
     * Build a short "distinctive features" string from the pet description and
     * tags, to help people identify the animal on the poster.
     *
     * @param  array<string, mixed>  $fields
     */
    private function distinctiveFeatures(array $fields): string
    {
        $parts = [];

        $description = trim((string) ($fields['description'] ?? ''));
        $description = preg_replace('/\s+/u', ' ', $description) ?? $description;
        if ($description !== '') {
            $parts[] = mb_substr($description, 0, 300);
        }

        $tags = array_values(array_filter(array_map(
            fn ($tag): string => trim((string) $tag),
            is_array($fields['tags'] ?? null) ? $fields['tags'] : [],
        ), fn (string $tag): bool => $tag !== ''));
        if ($tags !== []) {
            $parts[] = 'Características: '.implode(', ', $tags);
        }

        return implode(' — ', $parts);
    }

    private function formatDate(string $date): string
    {
        if ($date === '') {
            return '';
        }
        try {
            return Carbon::parse($date)->format('d/m/Y');
        } catch (\Throwable) {
            return $date;
        }
    }

    private function recordUsage(ImageResponse $response): void
    {
        try {
            $usage = $response->usage;
            $provider = $response->meta->provider;
            $model = $response->meta->model;
            $cost = $this->calculator->tokenCost($usage, $provider, $model);

            AiUsage::create([
                'context' => AiUsageContext::PosterImage,
                'provider' => $provider,
                'model' => $model,
                'prompt_tokens' => $usage->uncachedInputTokens(),
                'completion_tokens' => $usage->outputTokens,
                'cache_read_tokens' => $usage->cacheReadInputTokens ?? 0,
                'cache_write_tokens' => $usage->cacheWriteInputTokens ?? 0,
                'ai_cost' => $cost,
                'cost' => $cost,
                'currency' => $this->calculator->currency(),
            ]);
        } catch (\Throwable $e) {
            logger()->warning('Poster image usage recording failed: '.$e->getMessage());
        }
    }
}
