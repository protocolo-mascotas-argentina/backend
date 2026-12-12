<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetCredentialReveal extends Model
{
    use HasFactory;

    public const KIND_REVEAL = 'reveal';

    public const KIND_MESSAGE = 'message';

    protected $fillable = [
        'pet_credential_id',
        'kind',
        'user_id',
        'ip_address',
        'user_agent',
        'finder_name',
        'finder_phone',
        'message',
    ];

    public function petCredential(): BelongsTo
    {
        return $this->belongsTo(PetCredential::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
