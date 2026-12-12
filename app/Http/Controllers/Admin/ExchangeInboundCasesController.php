<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExchangeInboundStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectExchangeInboundCaseRequest;
use App\Http\Requests\Admin\SendExchangeOutboundMatchRequest;
use App\Http\Requests\Admin\UpdateExchangeInboundSettingsRequest;
use App\Http\Requests\Admin\UpdateExchangePartnerInboundRequest;
use App\Models\ExchangeInboundCase;
use App\Models\ExchangePartner;
use App\Models\PetComparison;
use App\Services\Exchange\Inbound\InboundCases;
use App\Services\Exchange\Inbound\OutboundMatchSender;
use App\Settings\ExchangeSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Recibidos": found cases partners pushed to us. Staff switch receiving on,
 * decide per partner whether cases go live on arrival, approve or reject held
 * ones, bring back what a revocation hid, and tell a partner about a
 * coincidence they verified.
 */
class ExchangeInboundCasesController extends Controller
{
    public function __construct(private InboundCases $cases) {}

    public function settings(UpdateExchangeInboundSettingsRequest $request, ExchangeSettings $settings): RedirectResponse
    {
        $settings->inboundEnabled = $request->boolean('inbound_enabled');
        $settings->backlogAlert = (int) $request->validated('backlog_alert');
        $settings->save();

        activity('meidam')->causedBy($request->user())->withProperties(['inbound_enabled' => $settings->inboundEnabled, 'backlog_alert' => $settings->backlogAlert])->log('cambió la recepción de casos');

        return $this->back($settings->inboundEnabled ? 'Recepción de casos encendida.' : 'Recepción de casos apagada.');
    }

    public function partner(UpdateExchangePartnerInboundRequest $request, ExchangePartner $exchangePartner): RedirectResponse
    {
        $exchangePartner->fill([
            'auto_publish' => $request->boolean('auto_publish'),
            'outbound_base_url' => $request->validated('outbound_base_url'),
        ]);

        if ($request->boolean('forget_outbound_key')) {
            $exchangePartner->outbound_key = null;
        } elseif (filled($request->validated('outbound_key'))) {
            $exchangePartner->outbound_key = $request->validated('outbound_key');
        }

        $exchangePartner->save();

        activity('meidam')->causedBy($request->user())->performedOn($exchangePartner)->withProperties(['auto_publish' => $exchangePartner->auto_publish])->log('cambió cómo se reciben sus casos');

        return redirect()->route('admin.exchange-partners.show', $exchangePartner)->with('success', 'Guardado.');
    }

    public function approve(Request $request, ExchangeInboundCase $inboundCase): RedirectResponse
    {
        abort_unless($inboundCase->status === ExchangeInboundStatus::Held, 422, 'Solo se aprueban casos retenidos.');

        $this->cases->approve($inboundCase, $request->user());

        return $this->back($inboundCase->reference().' quedó publicado.');
    }

    public function reject(RejectExchangeInboundCaseRequest $request, ExchangeInboundCase $inboundCase): RedirectResponse
    {
        abort_if($inboundCase->status === ExchangeInboundStatus::Withdrawn, 422, 'La plataforma ya lo retiró.');

        $this->cases->reject($inboundCase, $request->user(), $request->validated('reason'));

        return $this->back($inboundCase->reference().' quedó rechazado.');
    }

    public function restore(Request $request, ExchangeInboundCase $inboundCase): RedirectResponse
    {
        abort_if($inboundCase->hidden_at === null, 422, 'El caso no está oculto.');

        $this->cases->restore($inboundCase, $request->user());

        return $this->back($inboundCase->reference().' se volvió a mostrar.');
    }

    public function sendMatch(SendExchangeOutboundMatchRequest $request, ExchangeInboundCase $inboundCase, PetComparison $comparison, OutboundMatchSender $sender): RedirectResponse
    {
        if ($blocker = $sender->blocker($inboundCase, $comparison)) {
            return $this->back($blocker, 'error');
        }

        $sender->queue($inboundCase, $comparison, $request->user(), $request->validated('note'));

        return $this->back("Avisamos a {$inboundCase->partner->name} la coincidencia {$comparison->reference()}.");
    }

    private function back(string $message, string $level = 'success'): RedirectResponse
    {
        return redirect()->to(route('admin.exchange-partners.index').'#recibidos')->with($level, $message);
    }
}
