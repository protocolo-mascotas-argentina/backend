<?php

namespace App\Actions;

use App\Enums\PosterTemplate;
use App\Models\PosterImage;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Image as InterventionImage;
use Intervention\Image\Laravel\Facades\Image;

class GeneratePoster
{
    private const SQUARE_W = 1080;

    private const SQUARE_H = 1080;

    private const VERTICAL_W = 1080;

    private const VERTICAL_H = 1920;

    private string $fontPath;

    private string $fontBoldPath;

    private string $fontBlackPath;

    private string $fontMonoPath;

    private string $logoPath;

    private string $watermarkPath;

    private string $territoryPath;

    private string $linkIconPath;

    private string $phoneIconPath;

    public function __construct()
    {
        $this->fontPath = resource_path('fonts/RobotoCondensed-Regular.ttf');
        $this->fontBoldPath = resource_path('fonts/RobotoCondensed-Bold.ttf');
        $this->fontBlackPath = resource_path('fonts/RobotoCondensed-Black.ttf');
        $this->fontMonoPath = resource_path('fonts/DejaVuSansMono-Bold.ttf');
        $this->logoPath = public_path('img/logo/misionmascota-logo-poster.png');
        $this->watermarkPath = storage_path('app/watermark/watermark.png');
        $this->territoryPath = public_path('img/posts/argentina-territory.png');
        $this->linkIconPath = public_path('img/posts/link-icon.png');
        $this->phoneIconPath = public_path('img/posts/phone-icon.png');
    }

    /**
     * @param  array<int, string>  $photoPaths  absolute filesystem paths to source photos (1-3)
     * @param  array{name?:?string,zone?:?string,province?:?string,date?:?string,phone?:?string,instagram?:?string,focus_x?:?float,focus_y?:?float,ai_score?:?float,reward?:?string,description?:?string,gender?:?string}  $fields
     */
    public function execute(PosterTemplate $template, array $photoPaths, array $fields, ?User $user = null, ?string $submissionUuid = null, ?string $caseKey = null): PosterImage
    {
        $square = $this->render($template, $photoPaths, $fields, self::SQUARE_W, self::SQUARE_H);
        $vertical = $this->render($template, $photoPaths, $fields, self::VERTICAL_W, self::VERTICAL_H);

        $folder = $user?->id ? "user-{$user->id}" : 'guest';
        $base = 'posters/'.$folder.'/'.(string) Str::uuid();

        Storage::disk('public')->put("{$base}/square.jpg", (string) $square->encode(new JpegEncoder(quality: 88)));
        Storage::disk('public')->put("{$base}/vertical.jpg", (string) $vertical->encode(new JpegEncoder(quality: 88)));

        $originalPhotoPath = null;
        $originalPhoto = $photoPaths[0] ?? null;
        if (is_string($originalPhoto) && file_exists($originalPhoto)) {
            $originalPhotoPath = "{$base}/original.jpg";
            $originalImage = Image::decodePath($originalPhoto)->orient();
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
    private function render(PosterTemplate $template, array $photoPaths, array $fields, int $width, int $height): InterventionImage
    {
        $canvas = Image::createImage($width, $height)->fill('#ffffff');
        $palette = $template->palette();

        $border = (int) round(min($width, $height) * 0.03);
        $innerX = $border;
        $innerY = $border;
        $innerW = $width - 2 * $border;
        $innerH = $height - 2 * $border;

        $photoH = (int) round($innerH * 0.50);
        $bannerH = (int) round($innerH * 0.10);
        $infoH = $innerH - $photoH - $bannerH;

        $isSquare = $width === $height;

        $this->drawFrame($canvas, $width, $height, $border, $palette);
        $this->drawPhotoArea($canvas, $photoPaths, $innerX, $innerY, $innerW, $photoH, $fields, $isSquare);
        $this->drawTerritoryIconOnPhoto($canvas, $innerX, $innerY, $photoH);
        $this->drawGenderBadge($canvas, $fields['gender'] ?? null, $innerX, $innerY, $innerW, $photoH);
        $this->drawLogoWatermark($canvas, $innerX, $innerY, $photoH);
        $this->drawMmnBadge($canvas, $fields['mmn'] ?? null, $innerX, $innerY, $innerW, $photoH);
        $this->drawRewardBanner($canvas, $template, $fields, $innerX, $innerY, $innerW, $photoH, $palette);
        $this->drawBanner($canvas, $template, $innerX, $innerY + $photoH, $innerW, $bannerH, $palette);
        $this->drawInfoPanel($canvas, $template, $fields, $innerX, $innerY + $photoH + $bannerH, $innerW, $infoH, $palette, $isSquare);

        return $canvas;
    }

    /**
     * @param  array<string, string>  $palette
     */
    private function drawFrame(InterventionImage $canvas, int $width, int $height, int $border, array $palette): void
    {
        $canvas->drawRectangle(function ($d) use ($width, $border, $palette) {
            $d->at(0, 0);
            $d->size($width, $border);
            $d->background($palette['primary']);
        });
        $canvas->drawRectangle(function ($d) use ($width, $height, $border, $palette) {
            $d->at(0, $height - $border);
            $d->size($width, $border);
            $d->background($palette['primary']);
        });
        $canvas->drawRectangle(function ($d) use ($height, $border, $palette) {
            $d->at(0, 0);
            $d->size($border, $height);
            $d->background($palette['primary']);
        });
        $canvas->drawRectangle(function ($d) use ($width, $height, $border, $palette) {
            $d->at($width - $border, 0);
            $d->size($border, $height);
            $d->background($palette['primary']);
        });
    }

    /**
     * @param  array<int, string>  $photoPaths
     */
    private function drawPhotoArea(InterventionImage $canvas, array $photoPaths, int $x, int $y, int $width, int $height, array $fields = [], bool $applyFocus = false): void
    {
        $valid = array_values(array_filter($photoPaths, fn ($p) => is_string($p) && file_exists($p)));
        $count = min(count($valid), 3);

        if ($count === 0) {
            $this->drawPhotoPlaceholder($canvas, $x, $y, $width, $height);

            return;
        }

        $focusX = $applyFocus && isset($fields['focus_x']) && is_numeric($fields['focus_x']) ? (float) $fields['focus_x'] : 0.5;
        $focusY = $applyFocus && isset($fields['focus_y']) && is_numeric($fields['focus_y']) ? (float) $fields['focus_y'] : 0.5;

        if ($count === 1) {
            $this->insertFitted($canvas, $valid[0], $x, $y, $width, $height, $focusX, $focusY);

            return;
        }

        if ($count === 2) {
            $half = (int) ($width / 2);
            $this->insertFitted($canvas, $valid[0], $x, $y, $half, $height);
            $this->insertFitted($canvas, $valid[1], $x + $half, $y, $width - $half, $height);

            return;
        }

        $heroH = (int) round($height * 0.6);
        $bottomH = $height - $heroH;
        $half = (int) ($width / 2);
        $this->insertFitted($canvas, $valid[0], $x, $y, $width, $heroH);
        $this->insertFitted($canvas, $valid[1], $x, $y + $heroH, $half, $bottomH);
        $this->insertFitted($canvas, $valid[2], $x + $half, $y + $heroH, $width - $half, $bottomH);
    }

    private function insertFitted(InterventionImage $canvas, string $path, int $x, int $y, int $w, int $h, ?float $focusX = null, ?float $focusY = null): void
    {
        try {
            $img = Image::decodePath($path)->orient();

            $sourceWidth = $img->width();
            $sourceHeight = $img->height();
            if ($sourceWidth <= 0 || $sourceHeight <= 0) {
                throw new \RuntimeException('Invalid source image dimensions');
            }

            $scale = max($w / $sourceWidth, $h / $sourceHeight);
            $resizedWidth = max($w, (int) round($sourceWidth * $scale));
            $resizedHeight = max($h, (int) round($sourceHeight * $scale));
            $img->resize($resizedWidth, $resizedHeight);

            $focusX = max(0.0, min(1.0, $focusX ?? 0.5));
            $focusY = max(0.0, min(1.0, $focusY ?? 0.5));
            $maxCropX = max(0, $resizedWidth - $w);
            $maxCropY = max(0, $resizedHeight - $h);
            $cropX = (int) round($resizedWidth * $focusX - ($w / 2));
            $cropY = (int) round($resizedHeight * $focusY - ($h / 2));
            $cropX = max(0, min($maxCropX, $cropX));
            $cropY = max(0, min($maxCropY, $cropY));

            $img->crop($w, $h, $cropX, $cropY);

            $this->applyTiledWatermark($img);
            $canvas->insert($img, $x, $y, 'top-left');
        } catch (\Throwable $e) {
            logger()->warning("Poster photo failed: {$e->getMessage()}");
            $this->drawPhotoPlaceholder($canvas, $x, $y, $w, $h);
        }
    }

    private function applyTiledWatermark(InterventionImage $photo): void
    {
        if (! file_exists($this->watermarkPath)) {
            return;
        }
        if ($photo->width() < 150 || $photo->height() < 150) {
            return;
        }

        try {
            $wm = Image::decodePath($this->watermarkPath)
                ->scaleDown(width: 300)
                ->rotate(45, 'ffffff00');

            $wmW = $wm->width();
            $wmH = $wm->height();
            $spacing = 5;

            for ($x = 0; $x < $photo->width(); $x += $wmW + $spacing) {
                for ($y = 0; $y < $photo->height(); $y += $wmH + $spacing) {
                    $photo->insert($wm, $x, $y, 'top-left', 0.22);
                }
            }
        } catch (\Throwable $e) {
            logger()->warning("Poster tiled watermark failed: {$e->getMessage()}");
        }
    }

    private function drawPhotoPlaceholder(InterventionImage $canvas, int $x, int $y, int $w, int $h): void
    {
        $canvas->drawRectangle(function ($d) use ($x, $y, $w, $h) {
            $d->at($x, $y);
            $d->size($w, $h);
            $d->background('#e5e7eb');
        });
        $canvas->text('Sin foto', (int) ($x + $w / 2), (int) ($y + $h / 2), function ($font) {
            $font->file($this->fontBoldPath);
            $font->size(48);
            $font->color('#9ca3af');
            $font->align('center', 'center');
        });
    }

    private function drawGenderBadge(InterventionImage $canvas, ?string $gender, int $innerX, int $innerY, int $innerW, int $photoH): void
    {
        if (! in_array($gender, ['M', 'F'], true)) {
            return;
        }

        $iconPath = public_path('img/posts/'.($gender === 'F' ? 'female.png' : 'male.png'));
        $ringColor = $gender === 'F' ? '#ec4899' : '#22b8e6';
        $size = (int) round($photoH * 0.16);
        $topLeftX = $innerX + $innerW - $size - 14;
        $topLeftY = $innerY + 14;

        $badge = $this->makeCircleBadge($size, $ringColor);
        $canvas->insert($badge, $topLeftX, $topLeftY, 'top-left');

        if (file_exists($iconPath)) {
            try {
                $iconSize = (int) round($size * 0.55);
                $icon = Image::decodePath($iconPath)->resize($iconSize, $iconSize);
                $offset = (int) round(($size - $iconSize) / 2);
                $canvas->insert($icon, $topLeftX + $offset, $topLeftY + $offset, 'top-left');
            } catch (\Throwable $e) {
                logger()->warning("Poster gender icon failed: {$e->getMessage()}");
            }
        }
    }

    /**
     * Build an anti-aliased white circular badge with a colored ring.
     * Rendered at 4x then downscaled so the edges are smooth (GD shapes are jagged).
     */
    private function makeCircleBadge(int $size, string $ringColor): InterventionImage
    {
        $scale = 4;
        $big = $size * $scale;
        $center = (int) ($big / 2);
        $badge = Image::createImage($big, $big);

        $badge->drawCircle(function ($d) use ($center, $big, $scale, $ringColor) {
            $d->at($center, $center);
            $d->diameter($big - 2 * $scale);
            $d->background($ringColor);
        });
        $badge->drawCircle(function ($d) use ($center, $big, $scale) {
            $d->at($center, $center);
            $d->diameter($big - 14 * $scale);
            $d->background('#ffffff');
        });

        return $badge->resize($size, $size);
    }

    private function drawTerritoryIconOnPhoto(InterventionImage $canvas, int $photoX, int $photoY, int $photoH): void
    {
        if (! file_exists($this->territoryPath)) {
            return;
        }

        try {
            $targetH = (int) round($photoH * 0.20);
            if ($targetH < 44) {
                return;
            }

            $icon = Image::decodePath($this->territoryPath)->scaleDown(height: $targetH);

            $margin = 12;
            $leftX = $photoX + $margin;
            $topY = $photoY + $photoH - $targetH - $margin;

            $canvas->insert($icon, $leftX, $topY, 'top-left');
        } catch (\Throwable $e) {
            logger()->warning("Poster territory icon failed: {$e->getMessage()}");
        }
    }

    private function drawLogoWatermark(InterventionImage $canvas, int $innerX, int $innerY, int $photoH): void
    {
        if (! file_exists($this->logoPath)) {
            return;
        }

        try {
            $logoSize = (int) round($photoH * 0.16);
            $logo = Image::decodePath($this->logoPath)->resize($logoSize, $logoSize);
            $canvas->insert($logo, $innerX + 12, $innerY + 12, 'top-left');
        } catch (\Throwable $e) {
            logger()->warning("Poster logo failed: {$e->getMessage()}");
        }
    }

    /**
     * Draw the MMN case number as a black badge in the bottom-right corner of the photo.
     */
    private function drawMmnBadge(InterventionImage $canvas, mixed $mmn, int $innerX, int $innerY, int $innerW, int $photoH): void
    {
        $mmn = trim((string) ($mmn ?? ''));
        if ($mmn === '') {
            return;
        }

        $text = 'MMN '.$mmn;
        $fontSize = max(18, (int) round($photoH * 0.045));
        $padX = (int) round($fontSize * 0.6);
        $padY = (int) round($fontSize * 0.4);
        $margin = 14;

        $textW = $this->measureTextWidth($text, $this->fontMonoPath, $fontSize);
        $textH = $this->measureTextHeight($text, $this->fontMonoPath, $fontSize);

        $right = $innerX + $innerW - $margin;
        $bottom = $innerY + $photoH - $margin;
        $left = $right - $textW - 2 * $padX;
        $top = $bottom - $textH - 2 * $padY;

        $canvas->drawRectangle(function ($d) use ($left, $top, $right, $bottom) {
            $d->at($left, $top);
            $d->size($right - $left, $bottom - $top);
            $d->background('#000000');
        });

        $canvas->text($text, (int) round(($left + $right) / 2), (int) round(($top + $bottom) / 2), function ($font) use ($fontSize) {
            $font->file($this->fontMonoPath);
            $font->size($fontSize);
            $font->color('#ffffff');
            $font->align('center', 'center');
        });
    }

    /**
     * @param  array<string, string>  $palette
     */
    private function drawBanner(InterventionImage $canvas, PosterTemplate $template, int $x, int $y, int $width, int $height, array $palette): void
    {
        $canvas->drawRectangle(function ($d) use ($x, $y, $width, $height, $palette) {
            $d->at($x, $y);
            $d->size($width, $height);
            $d->background($palette['primary']);
        });

        $text = $template->posterBanner();
        $size = $this->fitTextSize($text, $width - 80, $height, 0.55, 0.7);
        $canvas->text($text, (int) ($x + $width / 2), (int) ($y + $height / 2), function ($font) use ($size) {
            $font->file($this->fontBlackPath);
            $font->size($size);
            $font->color('#ffffff');
            $font->align('center', 'center');
        });
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $palette
     */
    private function drawInfoPanel(InterventionImage $canvas, PosterTemplate $template, array $fields, int $x, int $y, int $width, int $height, array $palette, bool $isSquare): void
    {
        $canvas->drawRectangle(function ($d) use ($x, $y, $width, $height) {
            $d->at($x, $y);
            $d->size($width, $height);
            $d->background('#ffffff');
        });

        $padX = (int) round($width * 0.05);
        $cursorY = $y + (int) round($height * 0.04);

        $subtitleSize = (int) round($height * 0.06);
        $canvas->text($template->posterSubtitle(), (int) ($x + $width / 2), $cursorY, function ($font) use ($subtitleSize) {
            $font->file($this->fontBoldPath);
            $font->size($subtitleSize);
            $font->color('#111827');
            $font->align('center', 'top');
        });
        $cursorY += $subtitleSize + (int) round($height * 0.02);

        $name = trim((string) ($fields['name'] ?? ''));
        if ($name !== '') {
            $nameSize = $this->fitTextSize(mb_strtoupper($name), $width - 2 * $padX, (int) ($height * 0.18), 0.6, 0.95);
            $canvas->text(mb_strtoupper($name), (int) ($x + $width / 2), $cursorY, function ($font) use ($nameSize) {
                $font->file($this->fontBoldPath);
                $font->size($nameSize);
                $font->color('#111827');
                $font->align('center', 'top');
            });
            $cursorY += $nameSize + (int) round($height * 0.02);
        }

        $phone = trim((string) ($fields['phone'] ?? ''));
        $instagram = trim((string) ($fields['instagram'] ?? ''));
        $instagram = ltrim($instagram, '@');
        $inlineContact = $isSquare && $phone !== '' && $instagram !== '';
        $phoneH = (! $inlineContact && $phone !== '') ? (int) round($height * 0.16) : 0;
        $instagramH = (! $inlineContact && $instagram !== '') ? (int) round($height * 0.12) : 0;
        $contactH = $inlineContact ? (int) round($height * 0.16) : 0;
        $watermarkH = (int) round($height * 0.08);
        $columnsBottom = $y + $height - $phoneH - $instagramH - $contactH - $watermarkH - (int) round($height * 0.03);
        $columnsTop = $cursorY;
        $columnsH = max(0, $columnsBottom - $columnsTop);

        $leftColumnBottom = $columnsTop;
        if ($columnsH > 40) {
            $leftColumnBottom = $this->drawTwoColumns($canvas, $template, $fields, $x + $padX, $columnsTop, $width - 2 * $padX, $columnsH);
        }

        $afterColumnsY = $y + $height - $phoneH - $instagramH - $contactH - $watermarkH - (int) round($height * 0.015);

        if ($contactH > 0) {
            $this->drawContactRow(
                $canvas,
                $phone,
                $instagram,
                $width - 2 * $padX,
                $contactH,
                (int) ($x + $width / 2),
                (int) ($afterColumnsY + $contactH / 2),
                $palette['primary'],
            );
            $afterColumnsY += $contactH + (int) round($height * 0.012);
        }

        if ($phoneH > 0) {
            $this->drawPhoneLine(
                $canvas,
                $phone,
                $width - 2 * $padX,
                $phoneH,
                (int) ($x + $width / 2),
                (int) ($afterColumnsY + $phoneH / 2),
                $palette['primary'],
            );

            $afterColumnsY += $phoneH + (int) round($height * 0.012);
        }

        if ($instagramH > 0) {
            $instagramHandle = mb_substr($instagram, 0, 30);

            $instagramLabel = '@'.$instagramHandle;
            $instagramSize = $this->fitTextSize($instagramLabel, $width - 2 * $padX, $instagramH, 0.55, 0.85);
            $canvas->text($instagramLabel, (int) ($x + $width / 2), (int) ($afterColumnsY + $instagramH / 2), function ($font) use ($instagramSize) {
                $font->file($this->fontBoldPath);
                $font->size($instagramSize);
                $font->color('#4b5563');
                $font->align('center', 'center');
            });
        }

        $this->drawWatermarkFooter($canvas, $x, $y + $height - $watermarkH, $width, $watermarkH, $fields);
    }

    /**
     * Footer row: link icon + website.
     */
    /**
     * @param  array<string, mixed>  $fields
     */
    private function drawWatermarkFooter(InterventionImage $canvas, int $x, int $y, int $width, int $footerH, array $fields = []): void
    {
        $centerX = $x + (int) ($width / 2);
        $midY = $y + (int) round($footerH * 0.55);

        $ruleW = (int) round($width * 0.5);
        $canvas->drawRectangle(function ($d) use ($centerX, $ruleW, $y) {
            $d->at($centerX - (int) ($ruleW / 2), $y);
            $d->size($ruleW, 2);
            $d->background('#e5e7eb');
        });

        $site = (string) config('biz.site_host');
        $textColor = '#1f2937';

        $fontSize = (int) round($footerH * 0.38);
        $iconSize = (int) round($footerH * 0.52);
        $iconGap = (int) round($iconSize * 0.30);

        $siteW = $this->measureTextWidth($site, $this->fontBoldPath, $fontSize);
        $totalW = $iconSize + $iconGap + $siteW;

        $cursorX = $centerX - (int) ($totalW / 2);
        $this->drawFooterSegment($canvas, $this->linkIconPath, $site, $cursorX, $midY, $iconSize, $iconGap, $fontSize, $textColor);

        $aiScore = isset($fields['ai_score']) && is_numeric($fields['ai_score']) ? (float) $fields['ai_score'] : null;
        if ($aiScore !== null) {
            $aiScore = max(0.0, min(10.0, $aiScore));
            $scoreLabel = 'Q'.round($aiScore, 1).'/10';
            $scoreSize = max(18, (int) round($footerH * 0.34));
            $scoreX = $x + $width - (int) round($width * 0.02);
            $scoreY = $y + $footerH - (int) round($footerH * 0.18);

            $canvas->text($scoreLabel, $scoreX, $scoreY, function ($font) use ($scoreSize) {
                $font->file($this->fontBoldPath);
                $font->size($scoreSize);
                $font->color('#9ca3af');
                $font->align('right', 'bottom');
            });
        }
    }

    private function drawFooterSegment(InterventionImage $canvas, string $iconPath, string $text, int $x, int $midY, int $iconSize, int $iconGap, int $fontSize, string $color): int
    {
        if (file_exists($iconPath)) {
            try {
                $icon = Image::decodePath($iconPath)->resize($iconSize, $iconSize);
                $canvas->insert($icon, $x, $midY - (int) ($iconSize / 2), 'top-left');
            } catch (\Throwable $e) {
                logger()->warning("Poster footer icon failed: {$e->getMessage()}");
            }
        }
        $textX = $x + $iconSize + $iconGap;
        $canvas->text($text, $textX, $midY, function ($font) use ($fontSize, $color) {
            $font->file($this->fontBoldPath);
            $font->size($fontSize);
            $font->color($color);
            $font->align('left', 'center');
        });

        return $textX + $this->measureTextWidth($text, $this->fontBoldPath, $fontSize);
    }

    /**
     * Exact rendered pixel width of a text run, for pixel-perfect footer alignment.
     */
    private function measureTextWidth(string $text, string $fontPath, int $fontSize): int
    {
        $box = imagettfbbox($fontSize, 0, $fontPath, $text);

        return $box === false ? 0 : (int) round(abs($box[2] - $box[0]));
    }

    /**
     * Exact rendered pixel height of a text run, used to size inline icons to the text.
     */
    private function measureTextHeight(string $text, string $fontPath, int $fontSize): int
    {
        $box = imagettfbbox($fontSize, 0, $fontPath, $text);

        return $box === false ? $fontSize : (int) round(abs($box[5] - $box[1]));
    }

    /**
     * Draw the phone number centred, prefixed with a phone icon tinted to the given colour.
     */
    private function drawPhoneLine(InterventionImage $canvas, string $phone, int $maxWidth, int $maxHeight, int $centerX, int $midY, string $color): void
    {
        $hasIcon = file_exists($this->phoneIconPath);

        $fontSize = $this->fitTextSize($phone, $maxWidth, $maxHeight, 0.55, 0.85);
        $iconSize = 0;
        $gap = 0;

        if ($hasIcon) {
            $gap = (int) round($fontSize * 0.2);
            $fontSize = $this->fitTextSize($phone, max(10, $maxWidth - $fontSize - $gap), $maxHeight, 0.55, 0.85);
            $gap = (int) round($fontSize * 0.2);
            $iconSize = (int) round($this->measureTextHeight($phone, $this->fontBoldPath, $fontSize) * 0.80);
        }

        $box = imagettfbbox($fontSize, 0, $this->fontBoldPath, $phone);
        $textLeftBearing = $box === false ? 0 : (int) round($box[0]);
        $textW = $box === false ? 0 : (int) round(abs($box[2] - $box[0]));

        $totalW = $hasIcon ? $iconSize + $gap + $textW : $textW;
        $startX = $centerX - (int) round($totalW / 2);

        // Compensate the glyph left side bearing so the icon + number group is exactly centred.
        $textX = $startX + ($hasIcon ? $iconSize + $gap : 0) - $textLeftBearing;

        if ($hasIcon) {
            try {
                $icon = Image::decodePath($this->phoneIconPath)->resize($iconSize, $iconSize);
                $this->tintImage($icon, $color);
                $canvas->insert($icon, $startX, $midY - (int) round($iconSize / 2), 'top-left');
            } catch (\Throwable $e) {
                logger()->warning("Poster phone icon failed: {$e->getMessage()}");
            }
        }

        $canvas->text($phone, $textX, $midY, function ($font) use ($fontSize, $color) {
            $font->file($this->fontBoldPath);
            $font->size($fontSize);
            $font->color($color);
            $font->align('left', 'center');
        });
    }

    /**
     * Draw the phone number and Instagram handle side by side on a single centred row.
     */
    private function drawContactRow(InterventionImage $canvas, string $phone, string $instagram, int $maxWidth, int $rowH, int $centerX, int $midY, string $color): void
    {
        $handle = '@'.mb_substr($instagram, 0, 30);
        $hasIcon = file_exists($this->phoneIconPath);

        $fontSize = $this->fitTextSize($phone.'  '.$handle, $maxWidth, $rowH, 0.55, 0.74);

        $measure = function (int $size) use ($phone, $handle, $hasIcon): array {
            $phoneBox = imagettfbbox($size, 0, $this->fontBoldPath, $phone);
            $handleBox = imagettfbbox($size, 0, $this->fontBoldPath, $handle);
            $iconSize = $hasIcon ? (int) round($this->measureTextHeight($phone, $this->fontBoldPath, $size) * 0.8) : 0;
            $iconGap = $hasIcon ? (int) round($size * 0.2) : 0;
            $sepGap = (int) round($size * 0.6);
            $phoneW = $phoneBox === false ? 0 : (int) round(abs($phoneBox[2] - $phoneBox[0]));
            $handleW = $handleBox === false ? 0 : (int) round(abs($handleBox[2] - $handleBox[0]));

            return [
                'phoneW' => $phoneW,
                'handleW' => $handleW,
                'phoneBearing' => $phoneBox === false ? 0 : (int) round($phoneBox[0]),
                'handleBearing' => $handleBox === false ? 0 : (int) round($handleBox[0]),
                'iconSize' => $iconSize,
                'iconGap' => $iconGap,
                'sepGap' => $sepGap,
                'total' => $iconSize + $iconGap + $phoneW + $sepGap + $handleW,
            ];
        };

        $m = $measure($fontSize);
        if ($m['total'] > $maxWidth && $m['total'] > 0) {
            $fontSize = max(14, (int) floor($fontSize * $maxWidth / $m['total']));
            $m = $measure($fontSize);
        }

        $cursorX = $centerX - (int) round($m['total'] / 2);

        if ($m['iconSize'] > 0) {
            try {
                $icon = Image::decodePath($this->phoneIconPath)->resize($m['iconSize'], $m['iconSize']);
                $this->tintImage($icon, $color);
                $canvas->insert($icon, $cursorX, $midY - (int) round($m['iconSize'] / 2), 'top-left');
            } catch (\Throwable $e) {
                logger()->warning("Poster phone icon failed: {$e->getMessage()}");
            }
            $cursorX += $m['iconSize'] + $m['iconGap'];
        }

        $canvas->text($phone, $cursorX - $m['phoneBearing'], $midY, function ($font) use ($fontSize, $color) {
            $font->file($this->fontBoldPath);
            $font->size($fontSize);
            $font->color($color);
            $font->align('left', 'center');
        });
        $cursorX += $m['phoneW'] + $m['sepGap'];

        $canvas->text($handle, $cursorX - $m['handleBearing'], $midY, function ($font) use ($fontSize) {
            $font->file($this->fontBoldPath);
            $font->size($fontSize);
            $font->color('#4b5563');
            $font->align('left', 'center');
        });
    }

    /**
     * Recolour an icon (black source artwork) to the given hex colour in place.
     */
    private function tintImage(InterventionImage $image, string $hexColor): void
    {
        $rgb = sscanf(ltrim($hexColor, '#'), '%02x%02x%02x');
        if (! is_array($rgb) || count($rgb) !== 3) {
            return;
        }

        imagefilter($image->core()->native(), IMG_FILTER_COLORIZE, (int) $rgb[0], (int) $rgb[1], (int) $rgb[2]);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function drawTwoColumns(InterventionImage $canvas, PosterTemplate $template, array $fields, int $x, int $y, int $width, int $height): int
    {
        $colGap = (int) round($width * 0.04);
        $leftColW = (int) round(($width - $colGap) * 0.42);
        $descColW = $width - $colGap - $leftColW;

        $zone = trim((string) ($fields['zone'] ?? ''));
        $province = trim((string) ($fields['province'] ?? ''));
        $date = $this->formatDate(trim((string) ($fields['date'] ?? '')));
        $description = trim((string) ($fields['description'] ?? ''));

        $isSquareLayout = $height < 800;

        if ($isSquareLayout) {
            $labelSize = max(24, min(42, (int) round($height * 0.078)));
            $bodySize = max(25, min(44, (int) round($height * 0.12)));
        } else {
            $labelSize = max(30, min(58, (int) round($height * 0.090)));
            $bodySize = max(32, min(60, (int) round($height * 0.12)));
        }

        $leftLines = [];
        foreach (array_filter([$date, $zone, $province], fn ($l) => $l !== '') as $line) {
            foreach ($this->wrapToWidth($line, $leftColW, $bodySize, 2) as $sub) {
                $leftLines[] = $sub;
            }
        }
        $leftBottom = $this->drawColumn(
            $canvas,
            $template->leftFieldLabel(),
            $leftLines,
            $x,
            $y,
            $leftColW,
            $labelSize,
            $bodySize,
        );

        if ($description !== '') {
            $descBodyAvailH = max(40, $height - $labelSize - 26);
            $descFit = $this->fitParagraph($description, $descColW, $descBodyAvailH, 18, $bodySize);
            $this->drawColumn(
                $canvas,
                'DETALLES',
                $descFit['lines'],
                $x + $leftColW + $colGap,
                $y,
                $descColW,
                $labelSize,
                $descFit['size'],
            );
        }

        return $leftBottom;
    }

    /**
     * @param  array<int, string>  $bodyLines
     * @return int the Y coordinate below the last drawn line
     */
    private function drawColumn(InterventionImage $canvas, string $label, array $bodyLines, int $x, int $y, int $width, int $labelSize, int $bodySize): int
    {
        $labelSize = $this->fitTextSize($label, (int) round($width * 1.9), $labelSize + 10, 0.58, 1.0);
        $cursorY = $y;
        foreach ($this->wrapToWidth($label, $width, $labelSize, 2) as $line) {
            $canvas->text($line, $x, $cursorY, function ($font) use ($labelSize) {
                $font->file($this->fontBoldPath);
                $font->size($labelSize);
                $font->color('#111827');
                $font->align('left', 'top');
            });
            $cursorY += $labelSize + 4;
        }
        $cursorY += 12;

        foreach ($bodyLines as $line) {
            $canvas->text($line, $x, $cursorY, function ($font) use ($bodySize) {
                $font->file($this->fontPath);
                $font->size($bodySize);
                $font->color('#374151');
                $font->align('left', 'top');
            });
            $cursorY += $bodySize + 6;
        }

        return $cursorY;
    }

    /**
     * Wrap text so each line fits within the given pixel width at the given font size.
     *
     * @return array<int, string>
     */
    private function wrapToWidth(string $text, int $maxWidth, int $fontSize, int $maxLines): array
    {
        $charsPerLine = max(6, (int) floor($maxWidth / ($fontSize * 0.56)));

        return $this->wrap($text, $charsPerLine, $maxLines);
    }

    /**
     * Pick the largest font size at which the whole paragraph fits the box without truncation.
     *
     * @return array{size: int, lines: array<int, string>}
     */
    private function fitParagraph(string $text, int $maxWidth, int $maxHeight, int $minSize, int $maxSize): array
    {
        for ($size = $maxSize; $size > $minSize; $size--) {
            $charsPerLine = max(6, (int) floor($maxWidth / ($size * 0.56)));
            $lineCap = max(1, (int) floor($maxHeight / ($size + 6)));
            $lines = $this->wrap($text, $charsPerLine, $lineCap + 1);
            if (count($lines) <= $lineCap) {
                return ['size' => $size, 'lines' => $lines];
            }
        }

        $charsPerLine = max(6, (int) floor($maxWidth / ($minSize * 0.56)));
        $lineCap = max(1, (int) floor($maxHeight / ($minSize + 6)));

        return ['size' => $minSize, 'lines' => $this->wrap($text, $charsPerLine, $lineCap)];
    }

    /**
     * Draw the reward as a banner centred along the bottom of the photo, when the template allows it.
     *
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $palette
     */
    private function drawRewardBanner(InterventionImage $canvas, PosterTemplate $template, array $fields, int $innerX, int $innerY, int $innerW, int $photoH, array $palette): void
    {
        if (! $template->allowsReward()) {
            return;
        }

        $reward = trim((string) ($fields['reward'] ?? ''));
        if ($reward === '') {
            return;
        }

        $text = 'RECOMPENSA: '.$reward;
        $fontSize = max(18, (int) round($innerW * 0.030));
        $padX = (int) round($fontSize * 0.7);
        $padY = (int) round($fontSize * 0.42);
        $maxBannerW = (int) round($innerW * 0.46);

        $textW = $this->measureTextWidth($text, $this->fontBoldPath, $fontSize);
        if ($textW + 2 * $padX > $maxBannerW) {
            $fontSize = max(14, (int) floor($fontSize * ($maxBannerW - 2 * $padX) / max(1, $textW)));
            $padX = (int) round($fontSize * 0.7);
            $padY = (int) round($fontSize * 0.42);
            $textW = $this->measureTextWidth($text, $this->fontBoldPath, $fontSize);
        }

        $textH = $this->measureTextHeight($text, $this->fontBoldPath, $fontSize);
        $bannerW = $textW + 2 * $padX;
        $bannerH = $textH + 2 * $padY;
        $margin = 14;

        $centerX = $innerX + (int) round($innerW / 2);
        $left = $centerX - (int) round($bannerW / 2);
        $bottom = $innerY + $photoH - $margin;
        $top = $bottom - $bannerH;

        $canvas->drawRectangle(function ($d) use ($left, $top, $bannerW, $bottom, $palette) {
            $d->at($left, $top);
            $d->size($bannerW, $bottom - $top);
            $d->background($palette['primary']);
        });

        $canvas->text($text, $centerX, (int) round(($top + $bottom) / 2), function ($font) use ($fontSize) {
            $font->file($this->fontBoldPath);
            $font->size($fontSize);
            $font->color('#ffffff');
            $font->align('center', 'center');
        });
    }

    private function formatDate(string $date): string
    {
        if ($date === '') {
            return '';
        }
        try {
            $carbon = Carbon::parse($date)->locale('es');
            $dayName = mb_convert_case($carbon->isoFormat('dddd'), MB_CASE_TITLE, 'UTF-8');

            return $dayName.' '.$carbon->format('d/m/Y');
        } catch (\Throwable) {
            return $date;
        }
    }

    private function fitTextSize(string $text, int $maxWidth, int $maxHeight, float $charWidthRatio = 0.55, float $heightRatio = 0.85): int
    {
        $maxSize = (int) round($maxHeight * $heightRatio);
        $len = max(1, mb_strlen($text));
        $size = $maxSize;
        while ($size > 18 && $len * $size * $charWidthRatio > $maxWidth) {
            $size -= 2;
        }

        return $size;
    }

    /**
     * @return array<int, string>
     */
    private function wrap(string $text, int $maxPerLine, int $maxLines): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $current = '';
        foreach ($words as $word) {
            if (mb_strlen($current) + mb_strlen($word) + 1 > $maxPerLine) {
                $lines[] = $current;
                $current = $word;
                if (count($lines) >= $maxLines) {
                    break;
                }
            } else {
                $current = $current === '' ? $word : $current.' '.$word;
            }
        }
        if ($current !== '' && count($lines) < $maxLines) {
            $lines[] = $current;
        }
        if (count($lines) === $maxLines && mb_strlen(end($lines)) >= $maxPerLine - 1) {
            $lines[count($lines) - 1] = mb_substr($lines[count($lines) - 1], 0, $maxPerLine - 1).'…';
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, ?string>
     */
    private function sanitizePayload(array $fields): array
    {
        $keys = ['name', 'zone', 'province', 'date', 'phone', 'instagram', 'mmn', 'reward', 'description', 'gender', 'focus_x', 'focus_y', 'ai_score'];
        $out = [];
        foreach ($keys as $key) {
            $value = $fields[$key] ?? null;

            if (in_array($key, ['focus_x', 'focus_y', 'ai_score', 'mmn'], true)) {
                if ($key === 'mmn') {
                    $out[$key] = is_numeric($value) ? (string) max(1, (int) $value) : null;

                    continue;
                }

                if ($key === 'ai_score') {
                    $out[$key] = is_numeric($value) ? max(0.0, min(10.0, (float) $value)) : null;

                    continue;
                }

                $out[$key] = is_numeric($value) ? max(0.0, min(1.0, (float) $value)) : null;

                continue;
            }

            if (! is_string($value)) {
                $out[$key] = null;

                continue;
            }

            $sanitized = mb_substr(trim($value), 0, 255);
            if ($key === 'instagram' && $sanitized !== '') {
                $sanitized = '@'.ltrim($sanitized, '@');
            }

            $out[$key] = $sanitized;
        }

        return $out;
    }
}
