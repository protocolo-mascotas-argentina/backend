<?php

namespace App\Models;

use App\Traits\AppearsOnReunionsWall;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $token
 * @property string $species
 * @property string $pet_name
 * @property Carbon|null $credential_invited_at
 * @property-read LostPet|null $lost
 * @property-read FoundPet|null $found
 * @property-read Testimonial|null $bridgedTestimonial
 */
class ReunitedPet extends Model
{
    use AppearsOnReunionsWall;
    use HasFactory;

    protected $fillable = [
        'token',
        'species',
        'gender',
        'pet_name',
        'reunited_at',
        'reported_at',
        'story',
        'source',
        'source_detail',
        'acknowledgements',
        'testimonial',
        'testimonial_author',
        'testimonial_consent',
        'links',
        'lost_id',
        'found_id',
        'credential_invited_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'reunited_at' => 'datetime:Y-m-d',
        'reported_at' => 'datetime:Y-m-d',
        'created_at' => 'datetime:Y-m-d',
        'testimonial_consent' => 'boolean',
        'credential_invited_at' => 'datetime',
    ];

    public function lost(): BelongsTo
    {
        return $this->belongsTo(LostPet::class, 'lost_id');
    }

    public function found(): BelongsTo
    {
        return $this->belongsTo(FoundPet::class, 'found_id');
    }

    public function bridgedTestimonial(): HasOne
    {
        return $this->hasOne(Testimonial::class);
    }
}
