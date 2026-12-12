<?php

namespace App\Models;

use App\Utils\Enums\PostType;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property PostType $post_type
 * @property Species $species
 * @property int $revision
 * @property bool $enabled
 */
class PetInstructionSet extends Model
{
    use HasFactory;

    protected $fillable = [
        'post_type',
        'species',
        'headline',
        'subheadline',
        'acceptance_label',
        'revision',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'post_type' => PostType::class,
            'species' => Species::class,
            'revision' => 'integer',
            'enabled' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PetInstructionItem::class)->orderBy('position');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(PetInstructionAcceptance::class);
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('enabled', true);
    }

    public function label(): string
    {
        return $this->post_type->label().' · '.match ($this->species) {
            Species::DOG => 'Caninos',
            Species::CAT => 'Felinos',
            Species::ANY => 'Todas las especies',
        };
    }
}
