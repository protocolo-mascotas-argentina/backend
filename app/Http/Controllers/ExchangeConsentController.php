<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateExchangeConsentRequest;
use App\Models\Pet;
use Illuminate\Http\RedirectResponse;

/**
 * The owner's say on whether other search platforms receive their post through
 * MEIDAM-AR Intercambio. Shared by default; one click keeps it to ourselves.
 */
class ExchangeConsentController extends Controller
{
    public function update(Pet $pet, UpdateExchangeConsentRequest $request): RedirectResponse
    {
        $post = $request->casePost();
        $shared = $request->boolean('shared');

        $post->update(['exchange_opted_out_at' => $shared ? null : now()]);

        activity()
            ->causedBy($request->user())
            ->performedOn($post)
            ->withProperties(['type' => 'info', 'shared' => $shared])
            ->log($shared ? 'aceptó compartir el caso con otras plataformas' : 'pidió no compartir el caso con otras plataformas');

        return back()->with('exchange_consent', $shared
            ? 'Listo, el caso se comparte con otras plataformas de búsqueda.'
            : 'Listo, el caso ya no se comparte con otras plataformas. Si alguna ya lo tenía, le pedimos que lo borre.');
    }
}
