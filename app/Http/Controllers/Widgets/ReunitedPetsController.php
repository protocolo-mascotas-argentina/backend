<?php

namespace App\Http\Controllers\Widgets;

use App\Enums\PetPostKind;
use App\Http\Controllers\Controller;
use App\Services\Widgets\PetWidgetFeed;
use App\Services\Widgets\PetWidgetSpec;
use App\Utils\Enums\PostStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReunitedPetsController extends Controller
{
    public function __construct(private PetWidgetFeed $feed) {}

    /**
     * Good news travels furthest, so this one looks the widest of all.
     */
    public function index(Request $request): JsonResponse
    {
        return $this->feed->respond(
            new PetWidgetSpec(PetPostKind::Lost, PostStatus::REUNITED, radiusKm: 500, label: 'Nearby Reunited Pets'),
            $request,
        );
    }
}
