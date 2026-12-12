<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class CsrfTokenController extends Controller
{
    /**
     * Get a fresh CSRF token.
     *
     * This endpoint is useful for refreshing CSRF tokens in long-lived pages,
     * especially on mobile devices where the app may be backgrounded.
     */
    public function show(): JsonResponse
    {
        return response()->json([
            'token' => csrf_token(),
        ]);
    }
}
