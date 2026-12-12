<?php

namespace App\Http\Controllers\Widgets;

use App\Http\Controllers\Controller;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PetMarqueeController extends Controller
{
    public function index()
    {
        $thumbnails = Cache::remember('widget.pet_marquee_thumbnails', now()->addHours(6), function () {
            $getXSmallUrl = function ($pet): ?string {
                $xsmallPath = 'public/uploads/'.$pet->token.'/xsmall_thumb.jpg';

                if (Storage::exists($xsmallPath)) {
                    return asset('storage/uploads/'.$pet->token.'/xsmall_thumb.jpg');
                }

                return $pet->getThumbnailURL();
            };

            $lost = LostPet::query()
                ->whereNotNull('token')
                ->inRandomOrder()
                ->take(200)
                ->get()
                ->map($getXSmallUrl)
                ->filter();

            $found = FoundPet::query()
                ->whereNotNull('token')
                ->inRandomOrder()
                ->take(100)
                ->get()
                ->map($getXSmallUrl)
                ->filter();

            $seen = SeenPet::query()
                ->whereNotNull('token')
                ->where('status', PostStatus::ACTIVE->value)
                ->latest('id')
                ->take(50)
                ->get()
                ->map($getXSmallUrl)
                ->filter();

            return $lost->merge($found)->merge($seen)->values()->toArray();
        });

        return response()->json([
            'success' => true,
            'thumbnails' => $thumbnails,
        ]);
    }
}
