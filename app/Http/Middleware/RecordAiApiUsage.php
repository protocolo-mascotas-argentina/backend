<?php

namespace App\Http\Middleware;

use App\Models\AiUsageEvent;
use App\Services\PublicApi\AgentPetMatch;
use App\Services\PublicApi\AiUsageRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordAiApiUsage
{
    public function __construct(private AiUsageRecorder $recorder) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /**
     * Record usage after the response is sent, so it never adds latency.
     */
    public function terminate(Request $request, Response $response): void
    {
        if ($response->getStatusCode() >= 500) {
            return;
        }

        $action = $this->actionFromRoute($request);

        if ($action === null || $action === self::SELF_RECORDED) {
            return;
        }

        $this->recorder->record(
            AiUsageEvent::CHANNEL_API,
            $action,
            $request->ip(),
            $request->query(),
        );
    }

    /**
     * Scored searches record themselves, with their results ({@see AgentPetMatch}).
     */
    private const SELF_RECORDED = 'pets.match';

    private function actionFromRoute(Request $request): ?string
    {
        $name = $request->route()?->getName();

        if ($name === null) {
            return null;
        }

        return str_replace('api.v1.', '', $name);
    }
}
