<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateExchangePartner;
use App\Services\Exchange\ExchangeProtocol;
use App\Services\Exchange\ExchangeSearch;
use App\Services\Process\PetCompare\PetCompare;
use App\Services\Standards\MeidamDocumentValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * POST /meidam/v1/search: a partner sends one of its own cases and gets back
 * ours that our engine finds worth a look. It can't be used to browse: the
 * case has to be the partner's own, carry enough traits to compare, and each
 * key has a daily budget.
 */
class SearchController extends Controller
{
    /**
     * Without these a comparison says nothing, so a query lacking them is
     * refused rather than answered with noise.
     *
     * @var list<string>
     */
    private const array REQUIRED_TRAITS = ['species', 'size', 'coat_color_1'];

    public function __invoke(
        Request $request,
        ExchangeProtocol $protocol,
        MeidamDocumentValidator $validator,
        ExchangeSearch $search,
        PetCompare $engine,
    ): JsonResponse {
        $partner = AuthenticateExchangePartner::partner($request);
        $document = $request->json()->all();

        $errors = $validator->validate($document, ExchangeProtocol::DATA_VERSION);
        $kind = $search->caseKey($document);

        if ($errors === [] && $kind === null) {
            $errors['lost_pet,found_pet,seen_pet'] = ['Una búsqueda lleva uno de tus casos.'];
        }

        if ($errors === [] && $document[$kind]['origin']['publisher'] !== $partner->publisher) {
            $errors[$kind.'.origin.publisher'] = ["Solo se busca con casos propios: se espera {$partner->publisher}."];
        }

        if ($errors !== []) {
            return $protocol->problem('invalid-document', 'El documento no cumple MEIDAM-AR '.ExchangeProtocol::DATA_VERSION.'.', ['errors' => $errors]);
        }

        $missing = array_values(array_filter(self::REQUIRED_TRAITS, fn (string $trait): bool => ! isset($document['pet'][$trait])));

        if ($missing !== []) {
            return $protocol->problem('insufficient-pet', 'Falta '.collect($missing)->map(fn (string $trait): string => 'pet.'.$trait)->implode(', ').'.');
        }

        $budget = "meidam:{$partner->id}:searches";

        if (RateLimiter::tooManyAttempts($budget, (int) config('biz.exchange.limits.searches_per_day'))) {
            return $protocol->problem('rate-limited', 'Límite diario de búsquedas alcanzado.', headers: ['Retry-After' => (string) RateLimiter::availableIn($budget)]);
        }

        RateLimiter::hit($budget, 86400);

        $candidates = $search->search($document);

        $request->attributes->set(AuthenticateExchangePartner::LOG_ATTRIBUTE, [
            'origin' => $document[$kind]['origin']['id'],
            'candidates' => count($candidates),
        ]);

        return response()->json(['engine' => $engine->engine(), 'candidates' => $candidates], options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
