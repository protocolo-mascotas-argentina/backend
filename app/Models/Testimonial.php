<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Testimonial extends Model
{
    use HasFactory;

    protected $fillable = [
        'reunited_pet_id',
        'person_name',
        'pet_name',
        'case_number',
        'rating',
        'public_message',
        'private_message',
        'consent',
        'approved',
        'priority',
    ];

    protected $casts = [
        'consent' => 'boolean',
        'approved' => 'boolean',
        'rating' => 'integer',
        'priority' => 'integer',
    ];

    public function reunitedPet(): BelongsTo
    {
        return $this->belongsTo(ReunitedPet::class);
    }
}
