<?php

namespace App\Models;

use App\Enums\PosterTemplate;
use Database\Factories\PosterImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PosterImage extends Model
{
    /** @use HasFactory<PosterImageFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'submission_uuid',
        'case_key',
        'template',
        'payload',
        'square_path',
        'vertical_path',
        'original_photo_path',
        'disk',
        'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'template' => PosterTemplate::class,
            'payload' => 'array',
            'notified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function squareUrl(): string
    {
        return Storage::disk($this->disk)->url($this->square_path);
    }

    public function verticalUrl(): string
    {
        return Storage::disk($this->disk)->url($this->vertical_path);
    }
}
