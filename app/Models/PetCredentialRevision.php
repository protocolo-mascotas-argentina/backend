<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetCredentialRevision extends Model
{
    use HasFactory;

    protected $fillable = [
        'pet_credential_id',
        'version',
        'snapshot',
        'reason',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'version' => 'integer',
        ];
    }

    public function petCredential(): BelongsTo
    {
        return $this->belongsTo(PetCredential::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
