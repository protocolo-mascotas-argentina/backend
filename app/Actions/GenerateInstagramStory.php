<?php

namespace App\Actions;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Intervention\Image\Image as InterventionImage;
use Intervention\Image\Laravel\Facades\Image;

class GenerateInstagramStory
{
    private const CANVAS_WIDTH = 1080;

    private const CANVAS_HEIGHT = 1920;

    private const HEADER_HEIGHT = 280;

    private const FOOTER_HEIGHT = 440;

    private string $fontPath;

    private string $fontBoldPath;

    private string $logoPath;

    public function __construct()
    {
        $this->fontPath = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');
        $this->fontBoldPath = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $this->logoPath = public_path('img/logo/misionmascota-logo-square.png');
    }

    /**
     * Generate Instagram Story image for a pet.
     * Returns the image instance ready for response.
     */
    public function execute(Pet $pet): InterventionImage
    {
        $post = $pet->getPostModel();

        if (! $post) {
            throw new Exception('Pet must have an associated post (lost, found, or seen)');
        }

        $canvas = Image::createImage(self::CANVAS_WIDTH, self::CANVAS_HEIGHT)->fill('#000000');

        $this->addPetPhoto($canvas, $post);
        $this->addHeader($canvas, $post, $pet);
        $this->addLogo($canvas);
        $this->addGenderBadge($canvas, $pet);
        $this->addFooter($canvas, $post, $pet);

        return $canvas;
    }

    /**
     * Add pet photo to canvas (fitted to image section).
     */
    protected function addPetPhoto(InterventionImage $canvas, Model $post): void
    {
        $imagePath = $post->getPicturePath();

        if (! $imagePath || ! file_exists($imagePath)) {
            $this->addPlaceholder($canvas);

            return;
        }

        try {
            $petImage = Image::decodePath($imagePath);

            $imageHeight = self::CANVAS_HEIGHT - self::HEADER_HEIGHT - self::FOOTER_HEIGHT;
            $petImage->cover(self::CANVAS_WIDTH, $imageHeight);

            $canvas->insert($petImage, 0, self::HEADER_HEIGHT, 'top-left');

            $this->addGradientOverlay($canvas);
        } catch (Exception $e) {
            logger()->error("Failed to load pet image: {$e->getMessage()}");
            $this->addPlaceholder($canvas);
        }
    }

    /**
     * Add placeholder for missing pet images.
     */
    protected function addPlaceholder(InterventionImage $canvas): void
    {
        $startY = self::HEADER_HEIGHT;
        $endY = self::CANVAS_HEIGHT - self::FOOTER_HEIGHT;

        $canvas->drawRectangle(function ($draw) use ($startY, $endY) {
            $draw->at(0, $startY);
            $draw->size(self::CANVAS_WIDTH, $endY - $startY);
            $draw->background('#374151');
        });

        $centerY = $startY + (($endY - $startY) / 2);
        $canvas->text('Sin foto', self::CANVAS_WIDTH / 2, $centerY, function ($font) {
            $font->file($this->fontBoldPath);
            $font->size(60);
            $font->color('#9CA3AF');
            $font->align('center', 'center');
        });
    }

    /**
     * Add dark gradient overlay at bottom of photo for text readability.
     */
    protected function addGradientOverlay(InterventionImage $canvas): void
    {
        $gradientHeight = 400;
        $startY = self::CANVAS_HEIGHT - self::FOOTER_HEIGHT - $gradientHeight;

        for ($i = 0; $i < 20; $i++) {
            $y = $startY + ($i * 20);
            $opacity = ($i / 20) * 70;

            $canvas->drawRectangle(function ($draw) use ($y, $opacity) {
                $draw->at(0, $y);
                $draw->size(self::CANVAS_WIDTH, 20);
                $draw->background('rgba(0, 0, 0, '.($opacity / 100).')');
            });
        }
    }

    /**
     * Add colored header with post type and pet name.
     */
    protected function addHeader(InterventionImage $canvas, Model $post, Pet $pet): void
    {
        $colors = $this->getColorScheme($post);

        $canvas->drawRectangle(function ($draw) use ($colors) {
            $draw->at(0, 0);
            $draw->size(self::CANVAS_WIDTH, self::HEADER_HEIGHT);
            $draw->background($colors['header_bg']);
        });

        $canvas->text($colors['title'], self::CANVAS_WIDTH / 2, 100, function ($font) use ($colors) {
            $font->file($this->fontBoldPath);
            $font->size(60);
            $font->color($colors['text']);
            $font->align('center', 'center');
        });

        $petName = mb_strtoupper($pet->name);
        $canvas->text($petName, self::CANVAS_WIDTH / 2, 200, function ($font) use ($colors) {
            $font->file($this->fontBoldPath);
            $font->size(80);
            $font->color($colors['text']);
            $font->align('center', 'center');
        });
    }

    /**
     * Add logo overlay (top-right corner of header).
     */
    protected function addLogo(InterventionImage $canvas): void
    {
        if (! file_exists($this->logoPath)) {
            return;
        }

        try {
            $logoSize = 100;
            $logo = Image::decodePath($this->logoPath)->resize($logoSize, $logoSize);

            $logoX = self::CANVAS_WIDTH - 80;
            $logoY = 90;

            $canvas->drawCircle(function ($draw) use ($logoSize, $logoX, $logoY) {
                $draw->at($logoX, $logoY);
                $draw->diameter($logoSize + 20);
                $draw->background('rgba(255, 255, 255, 0.2)');
            });

            $canvas->insert($logo, $logoX, $logoY, 'center');
        } catch (Exception $e) {
            logger()->error("Failed to load logo: {$e->getMessage()}");
        }
    }

    /**
     * Add gender badge (right side).
     */
    protected function addGenderBadge(InterventionImage $canvas, Pet $pet): void
    {
        $genderText = $this->getGenderText($pet);
        $badgeX = self::CANVAS_WIDTH - 160;
        $badgeY = self::CANVAS_HEIGHT - self::FOOTER_HEIGHT - 200;

        $canvas->drawCircle(function ($draw) use ($badgeX, $badgeY) {
            $draw->at($badgeX, $badgeY);
            $draw->diameter(110);
            $draw->background('rgba(255, 255, 255, 0.3)');
        });

        $canvas->text($genderText, $badgeX, $badgeY, function ($font) {
            $font->file($this->fontBoldPath);
            $font->size(50);
            $font->color('#FFFFFF');
            $font->align('center', 'center');
        });
    }

    /**
     * Get gender text label (GD doesn't render emojis well).
     */
    protected function getGenderText(Pet $pet): string
    {
        return match ($pet->gender) {
            'M' => 'M',
            'H' => 'F',
            default => '?',
        };
    }

    /**
     * Add footer with location, case number, website.
     */
    protected function addFooter(InterventionImage $canvas, Model $post, Pet $pet): void
    {
        $startY = self::CANVAS_HEIGHT - self::FOOTER_HEIGHT;

        $locationText = $this->truncateText($post->location->zone, 40);
        $this->addTextWithShadow($canvas, $locationText, self::CANVAS_WIDTH / 2, $startY + 60, 40, false);

        $zoneText = $this->truncateText($post->location->state, 40);
        $this->addTextWithShadow($canvas, $zoneText, self::CANVAS_WIDTH / 2, $startY + 120, 35, false);

        $dateLabel = $this->getDateLabel($post);
        $this->addTextWithShadow($canvas, $dateLabel, self::CANVAS_WIDTH / 2, $startY + 170, 32, false);

        $colors = $this->getColorScheme($post);
        $caseBarY = $startY + 220;
        $canvas->drawRectangle(function ($draw) use ($caseBarY, $colors) {
            $draw->at(60, $caseBarY);
            $draw->size(self::CANVAS_WIDTH - 120, 100);
            $draw->background($colors['case_bg']);
        });

        $caseNumber = 'CASO MMN '.str_pad((string) $pet->id, 4, '0', STR_PAD_LEFT);
        $canvas->text($caseNumber, self::CANVAS_WIDTH / 2, $caseBarY + 50, function ($font) {
            $font->file($this->fontBoldPath);
            $font->size(50);
            $font->color('#FFFFFF');
            $font->align('center', 'center');
        });

        $this->addTextWithShadow($canvas, (string) config('biz.site_host'), self::CANVAS_WIDTH / 2, $startY + 380, 40, true);
    }

    /**
     * Helper: Add text with drop shadow for readability.
     */
    protected function addTextWithShadow(
        InterventionImage $canvas,
        string $text,
        int $x,
        int $y,
        int $size,
        bool $bold
    ): void {
        $fontFile = $bold ? $this->fontBoldPath : $this->fontPath;

        $canvas->text($text, $x + 2, $y + 2, function ($font) use ($fontFile, $size) {
            $font->file($fontFile);
            $font->size($size);
            $font->color('rgba(0, 0, 0, 0.8)');
            $font->align('center', 'center');
        });

        $canvas->text($text, $x, $y, function ($font) use ($fontFile, $size) {
            $font->file($fontFile);
            $font->size($size);
            $font->color('#FFFFFF');
            $font->align('center', 'center');
        });
    }

    /**
     * Get date label based on post type.
     */
    protected function getDateLabel(Model $post): string
    {
        $date = match (get_class($post)) {
            LostPet::class => $post->lost_at,
            FoundPet::class => $post->found_at,
            SeenPet::class => $post->seen_at,
            default => null,
        };

        if (! $date) {
            return '';
        }

        $prefix = match (get_class($post)) {
            LostPet::class => 'Se perdió el',
            FoundPet::class => 'Se encontró el',
            SeenPet::class => 'Se vio el',
            default => '',
        };

        return $prefix.' '.$date->format('d/m/Y');
    }

    /**
     * Truncate text to fit within a maximum character length.
     */
    protected function truncateText(string $text, int $maxLength): string
    {
        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        return mb_substr($text, 0, $maxLength - 3).'...';
    }

    /**
     * Get color scheme based on post type.
     */
    protected function getColorScheme(Model $post): array
    {
        return match (get_class($post)) {
            LostPet::class => [
                'header_bg' => '#DC2626',
                'case_bg' => '#DC2626',
                'text' => '#FFFFFF',
                'title' => 'BUSCAMOS A',
            ],
            FoundPet::class => [
                'header_bg' => '#059669',
                'case_bg' => '#059669',
                'text' => '#FFFFFF',
                'title' => 'ENCONTRAMOS A',
            ],
            SeenPet::class => [
                'header_bg' => '#2563EB',
                'case_bg' => '#2563EB',
                'text' => '#FFFFFF',
                'title' => 'AVISTADO',
            ],
            default => throw new Exception('Unsupported post type'),
        };
    }
}
