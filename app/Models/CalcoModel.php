<?php

namespace App\Models;

use App\Enums\CalcoAdhesive;
use App\Enums\CalcoCut;
use App\Enums\CalcoLamination;
use App\Enums\CalcoMaterial;
use App\Enums\CalcoOrientation;
use App\Enums\CalcoShape;
use App\Services\Calcos\CalcoPreview;
use Database\Factories\CalcoModelFactory;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A calco design people can print themselves, with the ficha técnica the
 * print shop follows. The artwork lives in its versions; the newest one is the
 * one handed out. Measures are the cut line; the master canvas adds the bleed
 * on every side.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 * @property CalcoShape $shape
 * @property float $width_mm
 * @property float $height_mm
 * @property float|null $corner_radius_mm
 * @property float $bleed_mm
 * @property float $safe_zone_mm
 * @property CalcoMaterial $material
 * @property CalcoAdhesive $adhesive
 * @property CalcoLamination $lamination
 * @property CalcoCut $cut
 * @property CalcoOrientation $orientation
 * @property string $color_profile
 * @property int $min_dpi
 * @property string|null $notes
 * @property int $sort_order
 * @property Carbon|null $published_at
 * @property-read CalcoModelVersion|null $currentVersion
 */
class CalcoModel extends Model
{
    /** @use HasFactory<CalcoModelFactory> */
    use HasFactory;

    use SoftDeletes;

    private const MM_PER_INCH = 25.4;

    /**
     * How far the master's proportions may drift from the canvas before we
     * assume it was exported for another size.
     */
    private const ASPECT_TOLERANCE = 0.01;

    protected $fillable = [
        'slug',
        'name',
        'description',
        'shape',
        'width_mm',
        'height_mm',
        'corner_radius_mm',
        'bleed_mm',
        'safe_zone_mm',
        'material',
        'adhesive',
        'lamination',
        'cut',
        'orientation',
        'color_profile',
        'min_dpi',
        'notes',
        'sort_order',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'shape' => CalcoShape::class,
            'width_mm' => 'float',
            'height_mm' => 'float',
            'corner_radius_mm' => 'float',
            'bleed_mm' => 'float',
            'safe_zone_mm' => 'float',
            'material' => CalcoMaterial::class,
            'adhesive' => CalcoAdhesive::class,
            'lamination' => CalcoLamination::class,
            'cut' => CalcoCut::class,
            'orientation' => CalcoOrientation::class,
            'min_dpi' => 'integer',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<CalcoModelVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(CalcoModelVersion::class);
    }

    /**
     * @return BelongsToMany<CalcoAccessRequest, $this>
     */
    public function accessRequests(): BelongsToMany
    {
        return $this->belongsToMany(CalcoAccessRequest::class, 'calco_access_request_model')->withPivot(['requested', 'approved']);
    }

    /**
     * @return HasOne<CalcoModelVersion, $this>
     */
    public function currentVersion(): HasOne
    {
        return $this->hasOne(CalcoModelVersion::class)->ofMany('number', 'max');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    /**
     * Published and with a master to hand out: what the public page lists.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePrintable(Builder $query): Builder
    {
        return $query->published()->whereHas('currentVersion');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    /**
     * The public sample of the current master. The query string changes with
     * the master and with how samples are drawn, so browsers holding a
     * cached copy fetch the new one.
     */
    public function previewUrl(): string
    {
        return route('store.calcos.print.preview', [
            'calcoModel' => $this,
            'v' => substr((string) $this->currentVersion?->sha256, 0, 12).'-'.pathinfo(CalcoPreview::FILENAME, PATHINFO_FILENAME),
        ]);
    }

    public function canvasWidthMm(): float
    {
        return $this->width_mm + 2 * $this->bleed_mm;
    }

    public function canvasHeightMm(): float
    {
        return $this->height_mm + 2 * $this->bleed_mm;
    }

    public function requiredWidthPx(): int
    {
        return (int) ceil($this->canvasWidthMm() / self::MM_PER_INCH * $this->min_dpi);
    }

    public function requiredHeightPx(): int
    {
        return (int) ceil($this->canvasHeightMm() / self::MM_PER_INCH * $this->min_dpi);
    }

    /**
     * The resolution a master of this size reaches over the whole canvas,
     * taking the weaker of the two axes.
     */
    public function effectiveDpi(int $widthPx, int $heightPx): int
    {
        return (int) round(min(
            $widthPx / ($this->canvasWidthMm() / self::MM_PER_INCH),
            $heightPx / ($this->canvasHeightMm() / self::MM_PER_INCH),
        ));
    }

    /**
     * Why the current master can't go out to print shops yet, or null when
     * it can.
     */
    public function printabilityIssue(): ?string
    {
        $version = $this->currentVersion;

        if ($version === null) {
            return 'Todavía no se cargó el archivo maestro.';
        }

        $expectedAspect = $this->canvasWidthMm() / $this->canvasHeightMm();
        $actualAspect = $version->width_px / $version->height_px;

        if (abs($actualAspect - $expectedAspect) / $expectedAspect > self::ASPECT_TOLERANCE) {
            return sprintf(
                'Las proporciones del archivo (%d × %d px) no coinciden con el lienzo de %s × %s mm con sangrado.',
                $version->width_px,
                $version->height_px,
                self::formatMm($this->canvasWidthMm()),
                self::formatMm($this->canvasHeightMm()),
            );
        }

        if ($version->width_px < $this->requiredWidthPx() || $version->height_px < $this->requiredHeightPx()) {
            return sprintf(
                'El archivo tiene %d × %d px (%d dpi efectivos); para %d dpi hacen falta al menos %d × %d px.',
                $version->width_px,
                $version->height_px,
                $this->effectiveDpi($version->width_px, $version->height_px),
                $this->min_dpi,
                $this->requiredWidthPx(),
                $this->requiredHeightPx(),
            );
        }

        return null;
    }

    /**
     * @throws DomainException when the master isn't fit to print
     */
    public function publish(): void
    {
        $issue = $this->printabilityIssue();

        if ($issue !== null) {
            throw new DomainException($issue);
        }

        $this->forceFill(['published_at' => $this->published_at ?? now()])->save();
    }

    public function unpublish(): void
    {
        $this->forceFill(['published_at' => null])->save();
    }

    /**
     * The ficha técnica as label and value rows, in the order a print shop
     * reads them. The cut size comes first because it is what gets quoted.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function specSheet(): array
    {
        $size = $this->shape === CalcoShape::Circle && $this->width_mm === $this->height_mm
            ? 'Ø '.self::formatMm($this->width_mm).' mm'
            : self::formatMm($this->width_mm).' × '.self::formatMm($this->height_mm).' mm';

        $shape = $this->shape->label();
        if ($this->shape === CalcoShape::RoundedRectangle && $this->corner_radius_mm) {
            $shape .= ' (R '.self::formatMm($this->corner_radius_mm).' mm)';
        }

        $rows = [
            ['label' => 'Medida final', 'value' => $size],
            ['label' => 'Forma', 'value' => $shape],
            ['label' => 'Sangrado', 'value' => self::formatMm($this->bleed_mm).' mm por lado'],
            ['label' => 'Zona segura', 'value' => self::formatMm($this->safe_zone_mm).' mm hacia adentro del corte'],
            ['label' => 'Lienzo del archivo', 'value' => self::formatMm($this->canvasWidthMm()).' × '.self::formatMm($this->canvasHeightMm()).' mm'],
            ['label' => 'Resolución mínima', 'value' => $this->min_dpi.' dpi ('.$this->requiredWidthPx().' × '.$this->requiredHeightPx().' px)'],
            ['label' => 'Material', 'value' => $this->material->label()],
            ['label' => 'Adhesivo', 'value' => $this->adhesive->label()],
            ['label' => 'Acabado', 'value' => $this->lamination->label()],
            ['label' => 'Corte', 'value' => $this->cut->label()],
            ['label' => 'Orientación', 'value' => $this->orientation->label()],
            ['label' => 'Perfil de color', 'value' => $this->color_profile],
        ];

        if ($this->notes) {
            $rows[] = ['label' => 'Notas', 'value' => $this->notes];
        }

        return $rows;
    }

    /**
     * A measure the way the ficha writes it: "101,6", "3", "1.200,5".
     */
    public static function formatMm(float $mm): string
    {
        return rtrim(rtrim(number_format($mm, 2, ',', '.'), '0'), ',');
    }
}
