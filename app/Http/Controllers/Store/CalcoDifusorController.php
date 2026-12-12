<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCalcoDifusorRequest;
use App\Mail\CalcoDifusorWelcome;
use App\Models\CalcoDifusor;
use App\Services\Mail\OutboundMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Signing up to take calcos to one's area, updating it, and leaving. The
 * welcome email goes once, on sign-up.
 */
class CalcoDifusorController extends Controller
{
    /**
     * Guests land here from the page: the auth middleware sends them to log
     * in and brings them back to the form.
     */
    public function join(): RedirectResponse
    {
        return redirect()->to(route('store.calcos.difusion').'#sumarte');
    }

    public function store(StoreCalcoDifusorRequest $request): RedirectResponse
    {
        $user = $request->user();
        $existing = $user->calcoDifusor()->first();

        $difusor = CalcoDifusor::query()->updateOrCreate(['user_id' => $user->id], $request->details());

        if ($existing === null) {
            activity()
                ->causedBy($user)
                ->performedOn($difusor)
                ->withProperties(['type' => 'info'])
                ->log('se sumó como difusor/a de calcos');

            OutboundMail::send(new CalcoDifusorWelcome($difusor->load('user')), $user->email);
        }

        return redirect()->to(route('store.calcos.difusion').'#sumarte')->with('difusion', $existing === null
            ? '¡Gracias por sumarte! Te mandamos por email lo esencial para arrancar.'
            : 'Listo, actualizamos tus datos.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $difusor = $request->user()->calcoDifusor()->first();

        if ($difusor !== null) {
            $difusor->delete();

            activity()
                ->causedBy($request->user())
                ->withProperties(['type' => 'info'])
                ->log('dejó la difusión de calcos');
        }

        return redirect()->to(route('store.calcos.difusion').'#sumarte')->with('difusion', 'Listo, ya no figurás como difusor/a. Gracias por lo que hiciste.');
    }
}
