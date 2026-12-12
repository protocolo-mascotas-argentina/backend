<?php

namespace App\Models;

use Database\Factories\CalcoModelVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One frozen master of a calco: the PNG exactly as uploaded and the cut line
 * drawn for it, each with its SHA-256. Versions are never edited or deleted,
 * so a package handed out months ago can still be checked against the file
 * it carried.
 *
 * @property int $id
 * @property int $calco_model_id
 * @property int $number
 * @property string $path
 * @property string $sha256
 * @property int $width_px
 * @property int $height_px
 * @property int $bytes
 * @property string|null $die_cut_path
 * @property string|null $die_cut_sha256
 * @property int|null $uploaded_by
 * @property-read CalcoModel $calcoModel
 */
class CalcoModelVersion extends Model
{
    /** @use HasFactory<CalcoModelVersionFactory> */
    use HasFactory;

    public const DISK = 'media-private';

    protected $fillable = [
        'calco_model_id',
        'number',
        'path',
        'sha256',
        'width_px',
        'height_px',
        'bytes',
        'die_cut_path',
        'die_cut_sha256',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'width_px' => 'integer',
            'height_px' => 'integer',
            'bytes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<CalcoModel, $this>
     */
    public function calcoModel(): BelongsTo
    {
        return $this->belongsTo(CalcoModel::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public static function directoryFor(CalcoModel $model, int $number): string
    {
        return "calcos/{$model->getKey()}/v{$number}";
    }

    public function label(): string
    {
        return 'v'.$this->number;
    }
}
