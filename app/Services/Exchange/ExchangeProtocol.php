<?php

namespace App\Services\Exchange;

use App\Models\ExchangePartner;
use App\Services\Standards\MeidamExchange;
use App\Settings\ExchangeSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The MEIDAM-AR Intercambio version our endpoints implement, and the pieces of
 * it every endpoint shares: the discovery file and the RFC 9457 errors, whose
 * titles come from the frozen protocol document.
 */
class ExchangeProtocol
{
    public const string VERSION = '0.3.0';

    public const string DATA_VERSION = '0.3.0';

    public function __construct(private MeidamExchange $exchange, private ExchangeSettings $settings) {}

    public static function isExchangeRequest(Request $request): bool
    {
        return $request->is('meidam/*') || $request->is('.well-known/meidam.json');
    }

    /**
     * @return array<string, mixed>
     */
    public function discovery(): array
    {
        return [
            'publisher' => (string) config('biz.exchange.publisher'),
            'name' => (string) config('app.name'),
            'base_url' => url('/meidam/v1'),
            'protocol_versions' => [self::VERSION],
            'meidam_versions' => [self::DATA_VERSION],
            'keys_url' => route('developers.keys.index'),
            'terms_url' => route('developers.exchange', ['version' => self::VERSION]),
            'contact_email' => (string) config('biz.contact_email'),
            'limits' => [
                ...config('biz.exchange.limits'),
                ...($this->settings->inboundEnabled ? [
                    'pushes_per_minute' => (int) config('biz.exchange.inbound.pushes_per_minute'),
                    'pushes_per_day' => (int) config('biz.exchange.inbound.pushes_per_day'),
                ] : []),
            ],
            ...($this->settings->inboundEnabled ? ['capabilities' => [ExchangePartner::CASES_WRITE]] : []),
        ];
    }

    /**
     * An RFC 9457 problem for one of the protocol's error codes.
     *
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $headers
     */
    public function problem(string $code, ?string $detail = null, array $extra = [], array $headers = []): JsonResponse
    {
        $error = collect($this->exchange->read(self::VERSION)['errors'])->firstWhere('code', $code);

        abort_if($error === null, 500, "Unknown MEIDAM-AR problem {$code}.");

        return response()->json(array_filter([
            'type' => $this->exchange->problemType($code),
            'title' => $error['title'],
            'status' => $error['status'],
            'detail' => $detail,
            ...$extra,
        ], fn (mixed $value): bool => $value !== null), $error['status'], ['Content-Type' => 'application/problem+json', ...$headers], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
