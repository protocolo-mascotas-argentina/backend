<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Services\Exchange\ExchangeProtocol;
use Illuminate\Http\JsonResponse;

/**
 * GET /.well-known/meidam.json: who we are in MEIDAM-AR Intercambio and where we
 * answer. Public, like any discovery file.
 */
class DiscoveryController extends Controller
{
    public function __invoke(ExchangeProtocol $protocol): JsonResponse
    {
        return response()->json($protocol->discovery(), options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
