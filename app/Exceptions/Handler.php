<?php

namespace App\Exceptions;

use App\Services\Exchange\ExchangeProtocol;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'account_password',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $exception)
    {
        if (ExchangeProtocol::isExchangeRequest($request)) {
            return $this->renderExchangeProblem($exception) ?? parent::render($request, $exception);
        }

        if ($exception instanceof ThrottleRequestsException && $request->expectsJson()) {
            return response()->json([
                'message' => 'Demasiadas solicitudes. Por favor, intentá en unos segundos.',
            ], 429, $exception->getHeaders());
        }

        return parent::render($request, $exception);
    }

    /**
     * Partner platforms don't run Laravel: under MEIDAM-AR Intercambio every
     * error is an RFC 9457 problem, never a redirect or an HTML page.
     */
    private function renderExchangeProblem(Throwable $exception): ?JsonResponse
    {
        $protocol = app(ExchangeProtocol::class);

        return match (true) {
            $exception instanceof ValidationException => $protocol->problem('invalid-request', $exception->validator->errors()->first(), ['errors' => $exception->errors()]),
            $exception instanceof ThrottleRequestsException => $protocol->problem('rate-limited', headers: $exception->getHeaders()),
            $exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 404 => $protocol->problem('not-found'),
            default => null,
        };
    }
}
