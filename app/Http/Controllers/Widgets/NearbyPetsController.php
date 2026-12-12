<?php

namespace App\Http\Controllers\Widgets;

use App\Enums\PetPostKind;
use App\Http\Controllers\Controller;
use App\Services\Widgets\PetWidgetFeed;
use App\Services\Widgets\PetWidgetSpec;
use App\Utils\Enums\PostStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NearbyPetsController extends Controller
{
    public function __construct(private PetWidgetFeed $feed) {}

    public function index(Request $request): JsonResponse
    {
        return $this->feed->respond(
            new PetWidgetSpec(PetPostKind::Lost, PostStatus::ACTIVE, radiusKm: 25, label: 'Nearby Lost Pets'),
            $request,
        );
    }
}
