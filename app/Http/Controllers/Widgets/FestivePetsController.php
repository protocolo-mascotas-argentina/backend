<?php

namespace App\Http\Controllers\Widgets;

use App\Http\Controllers\Controller;
use App\Services\Widgets\FestivePetWidgetSpec;
use App\Services\Widgets\PetWidgetFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FestivePetsController extends Controller
{
    public function __construct(private PetWidgetFeed $feed) {}

    public function index(Request $request): JsonResponse
    {
        return $this->feed->respond(new FestivePetWidgetSpec(radiusKm: 25), $request);
    }
}
