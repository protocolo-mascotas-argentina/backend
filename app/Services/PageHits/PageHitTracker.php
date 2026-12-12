<?php

namespace App\Services\PageHits;

use App\Models\PageHit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PageHitTracker
{
    public function __construct(private Request $request)
    {
        // ...
    }

    public function hit(string $identifier): void
    {
        $user = Auth::user();
        $userId = $user ? $user->id : null;

        PageHit::create([
            'user_id' => $userId,
            'ip_address' => $this->request->ip(),
            'hit_at' => now(),
            'identifier' => $identifier,
        ]);
    }
}
