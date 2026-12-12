<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exchange\ListExchangeCasesRequest;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Exchange\ExchangeCases;
use App\Services\Exchange\ExchangeProtocol;
use App\Services\Exchange\MeidamDocumentBuilder;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

/**
 * The cases we share through MEIDAM-AR Intercambio: a page of them, one by its
 * origin id, and its photos.
 */
class CasesController extends Controller
{
    public function __construct(
        private ExchangeCases $cases,
        private ExchangeProtocol $protocol,
        private MeidamDocumentBuilder $builder,
    ) {}

    public function index(ListExchangeCasesRequest $request): JsonResponse
    {
        try {
            $before = $this->cases->decodeCursor($request->input('cursor'));
        } catch (InvalidArgumentException) {
            return $this->protocol->problem('invalid-cursor');
        }

        $page = $this->cases->list($request->filters(), $request->integer('limit', 50), $before);

        return $this->json([
            'data' => $page['documents'],
            'next_cursor' => $page['next'] ? $this->cases->encodeCursor($page['next']) : null,
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $post = $this->resolve($id);

        if ($post instanceof JsonResponse) {
            return $post;
        }

        $document = $this->builder->build($post);

        return $document === null ? $this->protocol->problem('gone') : $this->json($document);
    }

    public function media(string $id): JsonResponse
    {
        $post = $this->resolve($id);

        if ($post instanceof JsonResponse) {
            return $post;
        }

        return $this->json(['photos' => $this->builder->photos($post->petable)]);
    }

    /**
     * The shared post behind an origin id, or the problem to answer instead: 404
     * when we never shared it, 410 when we did and stopped.
     */
    private function resolve(string $id): LostPet|FoundPet|SeenPet|JsonResponse
    {
        $change = $this->cases->change($id);

        if ($change === null) {
            return $this->protocol->problem('not-found');
        }

        $post = $this->cases->isShared($change) ? $this->cases->post($change) : null;

        return $post ?? $this->protocol->problem('gone');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function json(array $data): JsonResponse
    {
        return response()->json($data, options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
