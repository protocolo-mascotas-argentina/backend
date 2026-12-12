<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Extension\ExtensionAllowance;
use App\Services\PhotoLookup\ExtensionTokens;
use Illuminate\Http\Request;

/**
 * Endpoints the browser extension calls with the token the account approved
 * at /extension/conectar ({@see ExtensionTokens}).
 */
abstract class ExtensionApiController extends Controller
{
    protected function searcher(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->tokenCan(ExtensionTokens::ABILITY), 403);

        return $user;
    }

    /**
     * The extension's free credits for today ({@see ExtensionAllowance}).
     *
     * @return array{daily: int, remaining: int}
     */
    protected function freeCredits(User $user): array
    {
        $allowance = app(ExtensionAllowance::class);

        return ['daily' => $allowance->dailyCredits(), 'remaining' => $allowance->remaining($user)];
    }

    protected function ensureVerified(User $user): void
    {
        abort_unless($user->hasVerifiedEmail(), 403, 'Confirmá tu email en Misión Mascota para buscar por foto.');
    }
}
