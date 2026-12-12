<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateExchangePartner;
use App\Http\Requests\Exchange\StoreExchangeMatchRequest;
use App\Models\ExchangeMatchProposal;
use App\Services\Exchange\ExchangeCases;
use App\Services\Exchange\ExchangeProtocol;
use Illuminate\Http\JsonResponse;

/**
 * POST /meidam/v1/matches: a partner says one of our shared cases looks like
 * one of theirs. We keep it for our moderators; proposing the same pair again
 * returns the same receipt.
 */
class MatchesController extends Controller
{
    public function __invoke(StoreExchangeMatchRequest $request, ExchangeCases $cases, ExchangeProtocol $protocol): JsonResponse
    {
        $partner = AuthenticateExchangePartner::partner($request);
        $case = $request->validated('case');
        $candidate = $request->validated('candidate');

        if ($case['publisher'] !== config('biz.exchange.publisher')) {
            return $protocol->problem('invalid-request', 'case es un caso de '.config('biz.exchange.publisher').'.', ['errors' => ['case.publisher' => ['Se espera '.config('biz.exchange.publisher').'.']]]);
        }

        if ($candidate['publisher'] !== $partner->publisher) {
            return $protocol->problem('invalid-request', 'candidate es un caso propio.', ['errors' => ['candidate.publisher' => ["Se espera {$partner->publisher}."]]]);
        }

        $change = $cases->change($case['id']);
        $post = $change !== null && $cases->isShared($change) ? $cases->post($change) : null;

        if ($post === null) {
            return $protocol->problem('not-found', 'No compartimos un caso con ese identificador.');
        }

        $proposal = ExchangeMatchProposal::query()->firstOrCreate([
            'exchange_partner_id' => $partner->id,
            'origin_id' => $case['id'],
            'candidate_id' => $candidate['id'],
        ], [
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'candidate_publisher' => $candidate['publisher'],
            'candidate_url' => $candidate['url'],
            'score' => $request->validated('score'),
            'note' => $request->validated('note'),
            'status' => ExchangeMatchProposal::RECEIVED,
        ]);

        $request->attributes->set(AuthenticateExchangePartner::LOG_ATTRIBUTE, ['proposal' => $proposal->reference()]);

        return response()->json(['id' => $proposal->reference(), 'status' => 'received'], 202, options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
