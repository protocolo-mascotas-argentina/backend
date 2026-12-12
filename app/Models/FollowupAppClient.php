<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowupAppClient extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'client_id',
        'is_installed',
        'installed_at',
        'is_subscribed',
        'subscribed_at',
        'followed_count',
        'notifications_enabled',
        'platform',
        'app_version',
        'last_seen_at',
        'last_ip',
        'last_user_agent',
    ];

    protected $casts = [
        'is_installed' => 'boolean',
        'installed_at' => 'datetime',
        'is_subscribed' => 'boolean',
        'subscribed_at' => 'datetime',
        'followed_count' => 'integer',
        'notifications_enabled' => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
