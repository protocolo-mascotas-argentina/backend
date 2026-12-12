<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateExchangePartner;
use App\Models\ExchangeInboundCase;
use App\Models\ExchangePartner;
use App\Services\Exchange\ExchangeProtocol;
use App\Services\Exchange\Inbound\InboundCases;
use App\Services\Exchange\Inbound\InboundCaseValidator;
use App\Settings\ExchangeSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * MEIDAM-AR Intercambio 0.3.0, cases:write: a partner pushes its found cases
 * for us to publish (POST /cases), asks where one stands
 * (GET /cases/inbound/{id}) and takes one back (DELETE /cases/inbound/{id}).
 */
class InboundCasesController extends Controller
{
    public function __construct(
        private ExchangeProtocol $protocol,
        private ExchangeSettings $settings,
        private InboundCases $cases,
    ) {}

    public function store(Request $request, InboundCaseValidator $validator): JsonResponse
    {
        $partner = AuthenticateExchangePartner::partner($request);

        if ($refused = $this->refused($partner)) {
            return $refused;
        }

        $dryRun = $request->query('dry_run');

        if ($dryRun !== null && ! in_array($dryRun, ['0', '1'], true)) {
            return $this->protocol->problem('invalid-request', 'dry_run es 0 o 1.', ['errors' => ['dry_run' => ['Se espera 0 o 1.']]]);
        }

        $document = $request->json()->all();
        $errors = $validator->validate($partner, $document);

        if ($errors !== []) {
            return $this->protocol->problem('invalid-document', 'El documento no cumple MEIDAM-AR '.ExchangeProtocol::DATA_VERSION.' o las reglas de publicación.', ['errors' => $errors]);
        }

        if ($dryRun === '1') {
            return $this->json(['valid' => true]);
        }

        if ($limited = $this->limited($partner)) {
            return $limited;
        }

        $inbound = $this->cases->receive($partner, $document);

        if ($inbound === null) {
            return $this->protocol->problem('rejected-case', 'Este caso fue rechazado en moderación.');
        }

        $request->attributes->set(AuthenticateExchangePartner::LOG_ATTRIBUTE, ['inbound' => $inbound->reference(), 'origin' => $inbound->origin_id]);

        return $this->json($this->cases->status($inbound), 202);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $partner = AuthenticateExchangePartner::partner($request);

        if ($refused = $this->refused($partner)) {
            return $refused;
        }

        $inbound = $this->find($partner, $id);

        return $inbound === null
            ? $this->protocol->problem('not-found', 'No recibimos un caso tuyo con ese identificador.')
            : $this->json($this->cases->status($inbound));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $partner = AuthenticateExchangePartner::partner($request);

        if ($refused = $this->refused($partner)) {
            return $refused;
        }

        $inbound = $this->find($partner, $id);

        if ($inbound === null) {
            return $this->protocol->problem('not-found', 'No recibimos un caso tuyo con ese identificador.');
        }

        $this->cases->withdraw($inbound);

        $request->attributes->set(AuthenticateExchangePartner::LOG_ATTRIBUTE, ['inbound' => $inbound->reference(), 'origin' => $inbound->origin_id]);

        return $this->json($this->cases->status($inbound->refresh()));
    }

    private function refused(ExchangePartner $partner): ?JsonResponse
    {
        if (! $this->settings->inboundEnabled) {
            return $this->protocol->problem('forbidden', 'Todavía no recibimos casos de otras plataformas.');
        }

        if ($partner->write_terms_accepted_at === null) {
            return $this->protocol->problem('forbidden', 'Falta aceptar las condiciones de publicación en '.route('developers.keys.index').'.');
        }

        return null;
    }

    private function limited(ExchangePartner $partner): ?JsonResponse
    {
        $windows = [
            'minuto' => ["meidam:{$partner->id}:pushes:minute", 60, (int) config('biz.exchange.inbound.pushes_per_minute')],
            'día' => ["meidam:{$partner->id}:pushes:day", 86400, (int) config('biz.exchange.inbound.pushes_per_day')],
        ];

        foreach ($windows as $window => [$key, , $limit]) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                return $this->protocol->problem('rate-limited', "Límite de publicaciones por {$window} alcanzado.", headers: ['Retry-After' => (string) RateLimiter::availableIn($key)]);
            }
        }

        foreach ($windows as [$key, $seconds]) {
            RateLimiter::hit($key, $seconds);
        }

        return null;
    }

    private function find(ExchangePartner $partner, string $id): ?ExchangeInboundCase
    {
        return $partner->inboundCases()->where('origin_id', $id)->with('partner', 'foundPet.petable')->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
