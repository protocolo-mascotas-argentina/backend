<?php

namespace App\Http\Controllers\Widgets;

use App\Enums\PetPostKind;
use App\Http\Controllers\Controller;
use App\Services\Widgets\PetWidgetFeed;
use App\Services\Widgets\PetWidgetSpec;
use App\Utils\Enums\PostStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FoundPetsController extends Controller
{
    public function __construct(private PetWidgetFeed $feed) {}

    /**
     * Wider than the lost widget: someone holding a pet is worth showing to a
     * family searching from much further away.
     */
    public function index(Request $request): JsonResponse
    {
        return $this->feed->respond(
            new PetWidgetSpec(PetPostKind::Found, PostStatus::ACTIVE, radiusKm: 250, label: 'Nearby Found Pets'),
            $request,
        );
    }
}
