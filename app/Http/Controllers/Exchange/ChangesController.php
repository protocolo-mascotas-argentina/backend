<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exchange\ListExchangeChangesRequest;
use App\Models\ExchangeChange;
use App\Services\Exchange\ExchangeCases;
use App\Services\Exchange\ExchangeProtocol;
use App\Services\Exchange\MeidamDocumentBuilder;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

/**
 * GET /meidam/v1/changes: what changed since the partner's cursor. A case that
 * stopped being shared comes as a delete the partner must honour within 24 hours.
 */
class ChangesController extends Controller
{
    public function __invoke(
        ListExchangeChangesRequest $request,
        ExchangeCases $cases,
        ExchangeProtocol $protocol,
        MeidamDocumentBuilder $builder,
    ): JsonResponse {
        try {
            $after = $cases->decodeCursor($request->input('cursor'));
        } catch (InvalidArgumentException) {
            return $protocol->problem('invalid-cursor');
        }

        $rows = $cases->changes($after, $request->integer('limit', 100));
        $publisher = (string) config('biz.exchange.publisher');

        $changes = $rows->map(function (ExchangeChange $change) use ($cases, $builder, $publisher): ?array {
            $origin = ['publisher' => $publisher, 'id' => $change->origin_id, 'url' => $change->origin_url];
            $at = $change->occurred_at->toIso8601String();

            if ($change->event === ExchangeChange::DELETE) {
                return ['event' => ExchangeChange::DELETE, 'at' => $at, 'origin' => $origin];
            }

            $post = $cases->post($change);
            $document = $post ? $builder->build($post) : null;

            return $document ? ['event' => ExchangeChange::UPSERT, 'at' => $at, 'origin' => $origin, 'document' => $document] : null;
        })->filter()->values();

        $next = $rows->isNotEmpty() ? $rows->last()->id : ($after ?? (int) ExchangeChange::query()->max('id'));

        return response()->json([
            'changes' => $changes,
            'next_cursor' => $cases->encodeCursor($next),
        ], options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
