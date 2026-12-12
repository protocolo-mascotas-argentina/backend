<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstagramAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'handle',
        'name',
        'description',
        'avatar',
        'relevance',
        'verified_at',
        'species',
    ];

    public function getInstagramURL(): string
    {
        return 'https://instagram.com/'.$this->handle;
    }

    public function getProfileImageURL(): ?string
    {
        return asset('/storage/networks/instagram/'.$this->avatar);
    }

    public function getFollowersCount(): string
    {
        if ($this->relevance > 10000) {
            return number_format($this->relevance / 1000, 1).'k';
        }

        return number_format($this->relevance, 0, ',', '');
    }

    public function isVerified(): bool
    {
        return ! is_null($this->verified_at);
    }
}
