<?php

namespace App\Services\Newsletter;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Thin wrapper over the MailerLite v2 API (https://connect.mailerlite.com/api).
 *
 * Only the endpoints this integration needs are exposed. Every call is
 * idempotent from our side: the subscription state we want is recomputed from
 * our own consent records and pushed, so a retry can never double-subscribe.
 */
class MailerLiteClient
{
    private const GROUPS_CACHE_KEY = 'mailerlite.groups';

    private const GROUPS_CACHE_TTL = 300;

    private const GROUPS_PAGE_LIMIT = 100;

    private const ERROR_EXCERPT_LENGTH = 500;

    public function isConfigured(): bool
    {
        return filled(config('services.mailerlite.token'));
    }

    /**
     * All groups on the account, used to populate the admin mapping form.
     *
     * @return array<int, array{id: string, name: string, total: int}>
     */
    public function groups(bool $fresh = false): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        if ($fresh) {
            Cache::forget(self::GROUPS_CACHE_KEY);
        }

        return Cache::remember(self::GROUPS_CACHE_KEY, self::GROUPS_CACHE_TTL, function (): array {
            $groups = [];
            $page = 1;

            do {
                $payload = $this->request()
                    ->get('/groups', ['limit' => self::GROUPS_PAGE_LIMIT, 'page' => $page])
                    ->throw()
                    ->json('data', []);

                foreach ($payload as $group) {
                    $groups[] = [
                        'id' => (string) $group['id'],
                        'name' => (string) ($group['name'] ?? $group['id']),
                        'total' => (int) ($group['active_count'] ?? $group['total'] ?? 0),
                    ];
                }

                $page++;
            } while (count($payload) === self::GROUPS_PAGE_LIMIT);

            return $groups;
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findSubscriber(string $email): ?array
    {
        $response = $this->request()->get('/subscribers/'.rawurlencode($email));

        if ($response->status() === 404) {
            return null;
        }

        $this->guard($response, "No se pudo consultar el suscriptor {$email}");

        return $response->json('data');
    }

    /**
     * Create or update a subscriber. MailerLite treats POST /subscribers as an
     * upsert keyed on the email address.
     *
     * @param  array{fields?: array<string, mixed>, groups?: array<int, string>, status?: string, ip_address?: ?string, opted_in_at?: ?string, optin_ip?: ?string, subscribed_at?: ?string, resubscribe?: bool}  $attributes
     * @return array<string, mixed>
     */
    public function upsertSubscriber(string $email, array $attributes = []): array
    {
        $response = $this->request()->post('/subscribers', array_filter(
            array_merge(['email' => $email], $attributes),
            fn ($value): bool => $value !== null && $value !== []
        ));

        $this->guard($response, "No se pudo sincronizar el suscriptor {$email}");

        return $response->json('data', []);
    }

    /**
     * Group membership is added through the upsert call's `groups` field, which
     * is additive; only removal needs its own endpoint.
     */
    public function removeFromGroup(string $subscriberId, string $groupId): void
    {
        $response = $this->request()->delete("/subscribers/{$subscriberId}/groups/{$groupId}");

        if ($response->status() === 404) {
            return;
        }

        $this->guard($response, "No se pudo quitar el suscriptor {$subscriberId} del grupo {$groupId}");
    }

    /**
     * Flip the remote subscriber to unsubscribed. Used when the person opts out
     * of every audience, so MailerLite stops mailing them entirely.
     */
    public function unsubscribe(string $subscriberId): void
    {
        $response = $this->request()->put("/subscribers/{$subscriberId}", ['status' => 'unsubscribed']);

        if ($response->status() === 404) {
            return;
        }

        $this->guard($response, "No se pudo dar de baja al suscriptor {$subscriberId}");
    }

    /**
     * GDPR erasure. MailerLite purges the record within 30 days.
     */
    public function forget(string $subscriberId): void
    {
        $response = $this->request()->post("/subscribers/{$subscriberId}/forget");

        if ($response->status() === 404) {
            return;
        }

        $this->guard($response, "No se pudo eliminar al suscriptor {$subscriberId}");
    }

    private function request(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new MailerLiteException('MailerLite no está configurado: falta MAILERLITE_API_TOKEN.');
        }

        return Http::withToken((string) config('services.mailerlite.token'))
            ->acceptJson()
            ->asJson()
            ->baseUrl(rtrim((string) config('services.mailerlite.base_url'), '/'))
            ->timeout((int) config('services.mailerlite.timeout', 15))
            ->retry(3, 1000, function ($exception, $request) {
                $status = $exception instanceof RequestException
                    ? $exception->response->status()
                    : null;

                return $status === 429 || $status === null || $status >= 500;
            }, throw: false);
    }

    private function guard(Response $response, string $message): void
    {
        if ($response->successful()) {
            return;
        }

        $excerpt = $this->bodyExcerpt($response);

        throw new MailerLiteException(
            $message.' (HTTP '.$response->status().')'.($excerpt !== '' ? ': '.$excerpt : ''),
            $response->status(),
            $response->body()
        );
    }

    /**
     * MailerLite explains a refusal in the response body, which is the only way
     * to tell a suspended account from a blocked IP or a rejected address, so a
     * short excerpt travels with the exception message into failed_jobs and
     * sync_error. Firewall rejections come back as HTML, hence the tag strip.
     */
    private function bodyExcerpt(Response $response): string
    {
        $json = $response->json();

        $text = is_array($json)
            ? (string) json_encode(array_intersect_key($json, array_flip(['message', 'errors'])) ?: $json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : strip_tags(str_replace('<', ' <', $response->body()));

        return Str::limit(Str::squish($text), self::ERROR_EXCERPT_LENGTH);
    }
}
