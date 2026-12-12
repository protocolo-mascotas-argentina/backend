<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\FoundPetExpiryReminder;
use App\Mail\LostPetExpiryReminder;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Mail\OutboundMail;
use App\Utils\Enums\PostStatus;
use Closure;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\URL;

class ExpiryRemindersController extends Controller
{
    /**
     * Filters offered above the table, mapped to their label.
     *
     * @var array<string, string>
     */
    private const FILTERS = [
        'pending' => 'Pendientes de envío',
        'expired' => 'Expiradas',
        'reminded' => 'Recordatorios enviados',
    ];

    /**
     * How long after expiry a reminder is still considered useful.
     */
    private const REMINDER_WINDOW_DAYS = 15;

    /**
     * Display a listing of lost pets with their expiry reminder status
     */
    public function index(Request $request): View
    {
        $this->authorize('view form submissions');

        $filter = $this->resolveFilter($request);
        $posts = $this->postsFor(LostPet::query(), $filter);

        return view('admin.expiry-reminders.index', [
            'posts' => $posts,
            'rows' => $this->rows($posts->items(), 'admin.expiry-reminders.send.api'),
            'filter' => $filter,
            'availableFilters' => self::FILTERS,
            'stats' => $this->stats(LostPet::class),
            'reminderWindowDays' => self::REMINDER_WINDOW_DAYS,
        ]);
    }

    /**
     * Display a listing of found pets with their expiry reminder status
     */
    public function indexFoundPets(Request $request): View
    {
        $this->authorize('view form submissions');

        $filter = $this->resolveFilter($request);
        $posts = $this->postsFor(FoundPet::query(), $filter);

        return view('admin.expiry-reminders.found-pets', [
            'posts' => $posts,
            'rows' => $this->rows($posts->items(), 'admin.expiry-reminders.found-pets.send.api'),
            'filter' => $filter,
            'availableFilters' => self::FILTERS,
            'stats' => $this->stats(FoundPet::class),
            'reminderWindowDays' => self::REMINDER_WINDOW_DAYS,
        ]);
    }

    private function resolveFilter(Request $request): ?string
    {
        $filter = (string) $request->query('filter');

        return array_key_exists($filter, self::FILTERS) ? $filter : null;
    }

    /**
     * The listing query shared by both post types.
     *
     * @param  Builder<LostPet>|Builder<FoundPet>  $query
     */
    private function postsFor(Builder $query, ?string $filter): LengthAwarePaginator
    {
        $query->with(['user', 'contact', 'petable'])
            ->whereNotNull('expires_at')
            ->orderBy('expires_at', 'desc');

        $this->applyFilter($query, $filter);

        return $query->paginate(50)->withQueryString();
    }

    /**
     * @param  Builder<LostPet>|Builder<FoundPet>  $query
     */
    private function applyFilter(Builder $query, ?string $filter): void
    {
        match ($filter) {
            'expired' => $query
                ->where('expires_at', '<', now())
                ->where('status', PostStatus::ACTIVE->value),
            'reminded' => $query->whereNotNull('expiry_reminder_sent_at'),
            'pending' => $query
                ->where('expires_at', '<', now())
                ->where('status', PostStatus::ACTIVE->value)
                ->whereNull('expiry_reminder_sent_at')
                ->where('expires_at', '>=', now()->subDays(self::REMINDER_WINDOW_DAYS))
                ->where(fn (Builder $q) => $q
                    ->whereHas('user', fn (Builder $user) => $user->whereNotNull('email'))
                    ->orWhereHas('contact', fn (Builder $contact) => $contact->whereNotNull('email'))),
            default => null,
        };
    }

    /**
     * Counters shown above the table; they ignore the active filter on purpose
     * so the tabs report how much work each one holds.
     *
     * @param  class-string<LostPet|FoundPet>  $model
     * @return array<string, int>
     */
    private function stats(string $model): array
    {
        $base = fn (): Builder => $model::query()->whereNotNull('expires_at');

        $counts = ['total' => $base()->count()];

        foreach (array_keys(self::FILTERS) as $filter) {
            $query = $base();
            $this->applyFilter($query, $filter);
            $counts[$filter] = $query->count();
        }

        return $counts;
    }

    /**
     * Everything the table needs per post, so the view keeps no PHP.
     *
     * @param  array<int, LostPet|FoundPet>  $posts
     * @return array<int, array<string, mixed>>
     */
    private function rows(array $posts, string $sendRoute): array
    {
        $rows = [];

        foreach ($posts as $post) {
            $pet = $post->petable instanceof Pet ? $post->petable : null;
            $recipient = $this->recipientFor($post);
            $isExpired = $post->expires_at !== null && $post->expires_at->isPast();
            $daysExpired = $isExpired ? (int) $post->expires_at->diffInDays(now()) : 0;
            $alreadySent = $post->expiry_reminder_sent_at !== null;

            $rows[] = [
                'post' => $post,
                'petId' => $post->petable_id,
                'petName' => $pet?->name ?: 'Sin nombre',
                'profileUrl' => $pet !== null ? route('pet.profile', $pet) : null,
                'email' => $recipient['display'],
                'emailSource' => $recipient['source'],
                'expiresAt' => $post->expires_at?->format('d/m/Y'),
                'isExpired' => $isExpired,
                'daysExpired' => $daysExpired,
                'overWindow' => $daysExpired > self::REMINDER_WINDOW_DAYS,
                'reminderSentAt' => $post->expiry_reminder_sent_at?->format('d/m/Y H:i'),
                'alreadySent' => $alreadySent,
                'heartbeats' => (int) ($post->heartbeats ?? 0),
                'status' => PostStatus::tryFrom((string) $post->status),
                'canSend' => $isExpired && $daysExpired <= self::REMINDER_WINDOW_DAYS && $recipient['source'] !== null,
                'sendUrl' => route($sendRoute, $post),
            ];
        }

        return $rows;
    }

    /**
     * Which address a reminder would go to, and how it reads in the table.
     * Bounced addresses are kept out of the way but still shown, so an operator
     * can tell "no address" apart from "address we cannot use".
     *
     * @return array{email: ?string, source: ?string, display: string, bounced: bool}
     */
    private function recipientFor(LostPet|FoundPet $post): array
    {
        $userEmail = $post->user?->email;
        $contactEmail = $post->contact->email;
        $userBounced = $post->user?->email_bounced_at !== null;
        $contactBounced = $post->contact->email_bounced_at !== null;

        if ($userEmail && ! $userBounced) {
            return ['email' => $userEmail, 'source' => 'Usuario', 'display' => $userEmail, 'bounced' => false];
        }

        if ($contactEmail && ! $contactBounced) {
            return ['email' => $contactEmail, 'source' => 'Contacto', 'display' => $contactEmail, 'bounced' => false];
        }

        if ($userEmail) {
            return ['email' => null, 'source' => null, 'display' => $userEmail.' (rebotado)', 'bounced' => true];
        }

        if ($contactEmail) {
            return ['email' => null, 'source' => null, 'display' => $contactEmail.' (rebotado)', 'bounced' => true];
        }

        return ['email' => null, 'source' => null, 'display' => 'Sin email', 'bounced' => false];
    }

    /**
     * Why a reminder may not be sent right now, or null when it may.
     */
    private function blockReason(LostPet|FoundPet $post, array $recipient): ?string
    {
        if ($post->expiry_reminder_sent_at) {
            return 'Ya se envió un recordatorio para esta publicación el '.
                $post->expiry_reminder_sent_at->format('d/m/Y H:i').'. Usa "Forzar envío" para enviar de nuevo.';
        }

        if (! $post->expires_at || $post->expires_at->isFuture()) {
            return 'Esta publicación aún no ha expirado.';
        }

        if ($post->expires_at->diffInDays(now()) > self::REMINDER_WINDOW_DAYS) {
            return 'Esta publicación expiró hace más de '.self::REMINDER_WINDOW_DAYS.
                ' días. Usa "Forzar envío" si deseas enviar de todos modos.';
        }

        if ($recipient['email'] === null) {
            return $recipient['bounced']
                ? 'El email asociado ha sido bloqueado por rebotes (bounces). No se puede enviar el recordatorio.'
                : 'No hay email disponible para esta publicación (ni en usuario ni en contacto).';
        }

        return null;
    }

    /**
     * Manually send an expiry reminder for a lost pet, from the page itself.
     */
    public function sendReminder(Request $request, LostPet $lostPet): RedirectResponse
    {
        $this->authorize('manage posts');

        $result = $this->sendLostPetReminder($lostPet, $request->boolean('force'));

        return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Same send, answered as JSON for the table's inline buttons.
     */
    public function sendReminderApi(Request $request, LostPet $lostPet): JsonResponse
    {
        $this->authorize('manage posts');

        return $this->asJson($lostPet, $this->sendLostPetReminder($lostPet, $request->boolean('force')));
    }

    /**
     * Manually send an expiry reminder for a found pet.
     */
    public function sendFoundPetReminder(Request $request, FoundPet $foundPet): JsonResponse
    {
        $this->authorize('manage posts');

        return $this->asJson($foundPet, $this->sendFoundPetReminderResult($foundPet, $request->boolean('force')));
    }

    /**
     * @param  array{ok: bool, status: int, message: string}  $result
     */
    private function asJson(LostPet|FoundPet $post, array $result): JsonResponse
    {
        if (! $result['ok']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], $result['status']);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => [
                'sent_at' => $post->expiry_reminder_sent_at->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * @return array{ok: bool, status: int, message: string}
     */
    private function sendLostPetReminder(LostPet $lostPet, bool $force): array
    {
        return $this->send($lostPet, $force, fn (string $email, int $daysExpired) => new LostPetExpiryReminder(
            post: $lostPet,
            contactName: $this->contactName($lostPet),
            renewUrl: $this->signedPetUrl('lost-pet.renew', $lostPet),
            reunitedUrl: route('pet.action.reunited.create', ['pet' => $lostPet->petable_id]),
            desistUrl: $this->signedPetUrl('lost-pet.desist', $lostPet),
            daysExpired: $daysExpired,
        ));
    }

    /**
     * @return array{ok: bool, status: int, message: string}
     */
    private function sendFoundPetReminderResult(FoundPet $foundPet, bool $force): array
    {
        return $this->send($foundPet, $force, fn (string $email, int $daysExpired) => new FoundPetExpiryReminder(
            post: $foundPet,
            contactName: $this->contactName($foundPet),
            renewUrl: $this->signedPetUrl('found-pet.renew', $foundPet),
            adoptedUrl: $this->signedPetUrl('found-pet.adopted', $foundPet),
            reunitedUrl: route('pet.action.reunited.create', ['pet' => $foundPet->petable_id]),
            daysExpired: $daysExpired,
        ));
    }

    /**
     * The shared send: resolve the address, run the guards unless forced, mail
     * it synchronously so the operator sees the outcome, and stamp the post.
     *
     * @param  Closure(string, int): Mailable  $mailable
     * @return array{ok: bool, status: int, message: string}
     */
    private function send(LostPet|FoundPet $post, bool $force, Closure $mailable): array
    {
        if (! $post->petable instanceof Pet) {
            return ['ok' => false, 'status' => 422, 'message' => 'Esta publicación no tiene una ficha de mascota asociada.'];
        }

        $recipient = $this->recipientFor($post);

        if (! $force) {
            $reason = $this->blockReason($post, $recipient);

            if ($reason !== null) {
                return ['ok' => false, 'status' => 422, 'message' => $reason];
            }
        }

        $email = $force
            ? ($recipient['email'] ?? $post->user?->email ?: $post->contact->email)
            : $recipient['email'];

        if ($email === null) {
            return ['ok' => false, 'status' => 422, 'message' => 'No hay email disponible para esta publicación (ni en usuario ni en contacto).'];
        }

        $daysExpired = $post->expires_at !== null ? (int) $post->expires_at->diffInDays(now()) : 0;

        try {
            OutboundMail::send($mailable($email, $daysExpired), $email);
        } catch (Exception $e) {
            return ['ok' => false, 'status' => 500, 'message' => 'Error al enviar el email: '.$e->getMessage()];
        }

        $post->update(['expiry_reminder_sent_at' => now()]);

        return ['ok' => true, 'status' => 200, 'message' => 'Recordatorio encolado para '.$email];
    }

    /**
     * Renewal and closing links are signed so the owner can act straight from
     * the email without logging in; a month is long enough to be useful and
     * short enough to expire.
     */
    private function signedPetUrl(string $route, LostPet|FoundPet $post): string
    {
        return URL::temporarySignedRoute($route, now()->addDays(30), ['pet' => $post->petable_id]);
    }

    private function contactName(LostPet|FoundPet $post): string
    {
        return $post->contact->fullname ?: ($post->user?->name ?: 'Usuario');
    }
}
