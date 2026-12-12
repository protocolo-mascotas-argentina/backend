<?php

namespace App\Http\Controllers;

use App\Enums\ExchangePartnerStatus;
use App\Http\Requests\AcceptExchangeWriteTermsRequest;
use App\Http\Requests\StoreExchangePartnerRequest;
use App\Models\ExchangePartner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where a platform asks for MEIDAM-AR Intercambio access and, once a person on
 * our team approved it, takes its key. The key is shown once and never stored.
 */
class DeveloperKeysController extends Controller
{
    public function index(Request $request): View
    {
        return view('developers.keys', [
            'partners' => ExchangePartner::query()->whereBelongsTo($request->user())->latest()->get(),
        ]);
    }

    public function store(StoreExchangePartnerRequest $request): RedirectResponse
    {
        $partner = ExchangePartner::query()->create([
            ...$request->safe()->only(['name', 'publisher', 'contact_email', 'purpose']),
            'user_id' => $request->user()->id,
            'status' => ExchangePartnerStatus::Pending,
            'terms_accepted_at' => now(),
        ]);

        activity('meidam')->causedBy($request->user())->performedOn($partner)->log('pidió acceso al intercambio');

        return redirect()->route('developers.keys.index')
            ->with('success', 'Recibimos el pedido. Cuando lo aprobemos vas a poder generar la clave desde esta página.');
    }

    public function issue(Request $request, ExchangePartner $exchangePartner): RedirectResponse
    {
        abort_unless($exchangePartner->user_id === $request->user()->id, 403);
        abort_unless($exchangePartner->isActive(), 403, 'La plataforma todavía no tiene acceso.');

        $key = $exchangePartner->issueKey();

        activity('meidam')->causedBy($request->user())->performedOn($exchangePartner)->log('emitió una clave nueva');

        return redirect()->route('developers.keys.index')->with('exchange_key', $key);
    }

    /**
     * Pushing found cases (cases:write) commits the platform to more than
     * reading: the finder's consent and withdrawing within 24 hours.
     */
    public function acceptWriteTerms(AcceptExchangeWriteTermsRequest $request, ExchangePartner $exchangePartner): RedirectResponse
    {
        abort_unless($exchangePartner->canPush(), 403, 'La plataforma no tiene el permiso cases:write.');

        $exchangePartner->update(['write_terms_accepted_at' => now()]);

        activity('meidam')->causedBy($request->user())->performedOn($exchangePartner)->log('aceptó las condiciones de publicación');

        return redirect()->route('developers.keys.index')->with('success', 'Listo: ya podés publicar casos encontrados con tu clave.');
    }
}
