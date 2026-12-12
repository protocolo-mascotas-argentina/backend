<?php

namespace App\Models;

use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Background extends Model
{
    use HasFactory;

    protected $fillable = [
        'species',
        'collection',
        'name',
        'filename',
        'keyword',
        'enabled',
    ];

    public function getThumbnailURL(): ?string
    {
        $filename = $this->filename;
        $collection = $this->collection;
        $species = $this->species;

        $speciesDir = match ($species) {
            Species::DOG->value => 'dogs',
            Species::CAT->value => 'cats',
            Species::ANY->value => 'any',
            default => '',
        };

        $filePath = "/public/site/bgs/{$speciesDir}/{$collection}/{$filename}.jpg";

        if (! Storage::exists($filePath)) {
            return null;
        }

        return asset("/storage/site/bgs/{$speciesDir}/{$collection}/{$filename}.jpg");
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('enabled', true);
    }
}
