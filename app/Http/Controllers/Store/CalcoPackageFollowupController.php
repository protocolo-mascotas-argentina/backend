<?php

namespace App\Http\Controllers\Store;

use App\Enums\CalcoPrintOutcome;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnswerCalcoPackageFollowupRequest;
use App\Models\CalcoPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The holder telling us whether the calcos of a package got printed and
 * where they went. They can come back and change the answer.
 */
class CalcoPackageFollowupController extends Controller
{
    public function show(Request $request, CalcoPackage $calcoPackage): View
    {
        abort_unless($calcoPackage->user_id === $request->user()->id, 403);

        return view('store.calcos.contanos', [
            'package' => $calcoPackage->load('versions.calcoModel'),
            'outcomes' => CalcoPrintOutcome::cases(),
        ]);
    }

    public function store(AnswerCalcoPackageFollowupRequest $request, CalcoPackage $calcoPackage): RedirectResponse
    {
        $outcome = CalcoPrintOutcome::from($request->validated('print_outcome'));

        $calcoPackage->forceFill([
            'print_outcome' => $outcome,
            'printed_quantity' => $outcome === CalcoPrintOutcome::Printed ? (int) $request->validated('printed_quantity') : null,
            'placed_at' => filled($request->validated('placed_at')) ? trim($request->validated('placed_at')) : null,
            'followup_answered_at' => now(),
        ])->save();

        activity()
            ->causedBy($request->user())
            ->performedOn($calcoPackage)
            ->withProperties(['type' => 'info', 'outcome' => $outcome->value, 'quantity' => $calcoPackage->printed_quantity])
            ->log('contó qué pasó con las calcos de su paquete');

        return redirect()->to(route('store.calcos.print').'#paquetes')->with('calcos', $outcome === CalcoPrintOutcome::Printed
            ? '¡Gracias por imprimirlas y contarnos! Si las pegaste en comercios, podés registrarlos desde las instrucciones para tus calcos.'
            : '¡Gracias por contarnos!');
    }
}
