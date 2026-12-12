<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppReportReason;
use App\Enums\SightingReview;
use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\SighterVerdict;
use App\Services\MobileApp\AppSightingReview;
use App\Services\QuickSighting\SightingFunnel;
use App\Services\QuickSighting\SightingReunionCredit;
use App\Utils\Enums\SightseeingVisibility;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;

class QuickSightingsController extends Controller
{
    /**
     * Sort keys exposed in the query string mapped to the column they order by.
     *
     * @var array<string, string>
     */
    private const SORTABLE_COLUMNS = [
        'id' => 'id',
        'fecha' => 'created_at',
    ];

    /**
     * Link filters mapped to their human readable label.
     *
     * @var array<string, string>
     */
    private const STATUSES = [
        'vinculados' => 'Vinculados',
        'sin-vincular' => 'Sin vincular',
        'sin-registro' => 'Sin registro',
        'por-revisar' => 'De la app, por revisar',
        'con-cuenta' => 'De la app, con cuenta',
        'eliminados' => 'Eliminados',
    ];

    /**
     * Species as they arrive in the form payload.
     *
     * @var array<string, string>
     */
    private const SPECIES = [
        'DOG' => '🐕 Perro',
        'CAT' => '🐈 Gato',
    ];

    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [20, 50, 100];

    private const DEFAULT_PER_PAGE = 20;

    public function index(Request $request, SightingFunnel $funnel): View
    {
        $this->authorize('view form submissions');

        $search = $request->filled('search') ? trim((string) $request->query('search')) : null;
        $species = $this->resolveSpecies($request);
        $status = $this->resolveStatus($request);
        $sort = $this->resolveSort($request);
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $perPage = $this->resolvePerPage($request);

        $query = FormSubmission::query()
            ->withTrashed()
            ->where('type', 'QS')
            ->with(['user', 'quickSightseeing.linkedPost']);

        if ($species !== null) {
            $query->where('payload', 'like', '%"pet_species":"'.$species.'"%');
        }

        $this->applyStatus($query, $status);

        if ($search !== null && $search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('event_id', 'like', "%{$search}%")
                    ->orWhere('payload', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $quickSightings = $query
            ->orderBy(self::SORTABLE_COLUMNS[$sort], $direction)
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.quick-sightings.index', [
            'quickSightings' => $quickSightings,
            'rows' => $this->rows($quickSightings),
            'search' => $search,
            'currentSpecies' => $species,
            'availableSpecies' => self::SPECIES,
            'currentStatus' => $status,
            'availableStatuses' => self::STATUSES,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'stats' => $this->stats(),
            'funnel' => $funnel->counts(),
        ]);
    }

    private function resolveSpecies(Request $request): ?string
    {
        $species = (string) $request->query('species');

        return array_key_exists($species, self::SPECIES) ? $species : null;
    }

    private function resolveStatus(Request $request): ?string
    {
        $status = (string) $request->query('status');

        return array_key_exists($status, self::STATUSES) ? $status : null;
    }

    private function resolveSort(Request $request): string
    {
        $sort = $request->query('sort');

        if (is_string($sort) && array_key_exists($sort, self::SORTABLE_COLUMNS)) {
            return $sort;
        }

        return 'fecha';
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * A sighting is only linkable once it has a QuickSightseeing record, so the
     * two "pending" filters are kept apart. Deleted ones stay out of the rest.
     *
     * @param  Builder<FormSubmission>  $query
     */
    private function applyStatus(Builder $query, ?string $status): void
    {
        if ($status === null) {
            return;
        }

        if ($status === 'eliminados') {
            $query->whereNotNull('deleted_at');

            return;
        }

        $query->whereNull('deleted_at');

        match ($status) {
            'vinculados' => $query->whereHas('quickSightseeing', fn (Builder $q) => $q->whereNotNull('linked_post_id')),
            'sin-vincular' => $query->whereHas('quickSightseeing', fn (Builder $q) => $q->whereNull('linked_post_id')),
            'sin-registro' => $query->whereDoesntHave('quickSightseeing'),
            'por-revisar' => $query->whereHas('quickSightseeing', fn (Builder $q) => $q->where('review_status', SightingReview::Pending->value)),
            'con-cuenta' => $query->whereHas('quickSightseeing', fn (Builder $q) => $q->where('review_status', SightingReview::Trusted->value)),
            default => null,
        };
    }

    /**
     * Counters shown above the table; they ignore the active filters on purpose
     * so the numbers stay comparable between visits.
     *
     * @return array{total: int, recent: int, linked: int, deleted: int}
     */
    private function stats(): array
    {
        $base = fn (): Builder => FormSubmission::query()->where('type', 'QS');

        return [
            'total' => $base()->withTrashed()->count(),
            'recent' => $base()->where('created_at', '>=', now()->subDays(7))->count(),
            'linked' => $base()->whereHas('quickSightseeing', fn (Builder $q) => $q->whereNotNull('linked_post_id'))->count(),
            'deleted' => $base()->onlyTrashed()->count(),
        ];
    }

    /**
     * Everything the table needs out of each payload, resolved here so the view
     * stays free of PHP.
     *
     * @param  LengthAwarePaginator<int, FormSubmission>  $quickSightings
     * @return array<int, array<string, mixed>>
     */
    private function rows(LengthAwarePaginator $quickSightings): array
    {
        $rows = [];

        foreach ($quickSightings as $sighting) {
            $payload = $sighting->getPayload();
            $contact = $payload['contact_info'] ?? null;

            $rows[] = [
                'sighting' => $sighting,
                'seenAt' => $this->seenAtCell($payload, $sighting),
                'code' => substr((string) $sighting->event_id, -8),
                'hasContact' => is_string($contact) && trim($contact) !== '',
                'species' => self::SPECIES[$payload['pet_species'] ?? ''] ?? null,
                'location' => $this->locationCell($payload),
                'completion' => $this->completionCell($payload),
            ];
        }

        return $rows;
    }

    /**
     * The freshness tone answers the only question moderation asks here: was the
     * pet reported while the sighting was still actionable?
     *
     * @param  array<string, mixed>  $payload
     * @return array{formatted: string, label: string, tone: string}|null
     */
    private function seenAtCell(array $payload, FormSubmission $sighting): ?array
    {
        if (! isset($payload['seen_at'])) {
            return null;
        }

        $seenAt = Carbon::parse($payload['seen_at'])->timezone(config('app.timezone'));
        $delay = $seenAt->diffInMinutes($sighting->created_at);

        return [
            'formatted' => $seenAt->format('d/m/Y H:i'),
            'label' => match (true) {
                $delay < 60 => 'Reciente',
                $delay < 1440 => 'Mismo día',
                default => 'Demorado',
            },
            'tone' => match (true) {
                $delay < 60 => 'success',
                $delay < 1440 => 'warning',
                default => 'error',
            },
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{label: string, tone: string}
     */
    private function locationCell(array $payload): array
    {
        if (isset($payload['gps_latitude'], $payload['gps_longitude'])) {
            return ['label' => '📍 GPS', 'tone' => 'success'];
        }

        if (isset($payload['manual_location'])) {
            return ['label' => '📝 Manual', 'tone' => 'info'];
        }

        return ['label' => 'Sin ubicación', 'tone' => 'ghost'];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{formatted: string, label: string, tone: string}|null
     */
    private function completionCell(array $payload): ?array
    {
        if (! isset($payload['form_completion_time'])) {
            return null;
        }

        $seconds = (int) $payload['form_completion_time'];
        $minutes = intdiv($seconds, 60);

        return [
            'formatted' => $seconds < 60
                ? $seconds.'s'
                : $minutes.':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT),
            'label' => match (true) {
                $seconds < 60 => '⚡ Rápido',
                $seconds < 300 => '✅ Normal',
                default => '📝 Lento',
            },
            'tone' => match (true) {
                $seconds < 60 => 'success',
                $seconds < 300 => 'info',
                default => 'ghost',
            },
        ];
    }

    public function show(FormSubmission $formSubmission, SightingReunionCredit $reunionCredit)
    {
        $this->authorize('view form submissions');

        // Ensure it's a quick sighting
        if ($formSubmission->type !== 'QS') {
            abort(404);
        }

        // Load relationships
        $formSubmission->load(['quickSightseeing.linkedPost', 'quickSightseeing.linkedByUser', 'quickSightseeing.reviewedByUser']);

        $payload = json_decode($formSubmission->payload, true);

        // Get photos from storage
        $folder = 'storage/uploads/'.$formSubmission->event_id;
        $photos = [];

        if (File::isDirectory(public_path($folder))) {
            $files = File::files(public_path($folder));
            foreach ($files as $file) {
                $photos[] = [
                    'filename' => $file->getFilename(),
                    'url' => asset($folder.'/'.$file->getFilename()),
                ];
            }
        }

        // Generate WhatsApp shareable message
        $shareMessage = $this->generateWhatsAppMessage($formSubmission, $payload, $photos);

        $exifData = isset($payload['photos_exif_data'])
            ? json_decode($payload['photos_exif_data'], true)
            : null;

        $huellarDetails = $formSubmission->quickSightseeing?->huellar_details;

        $sighterVerdicts = $formSubmission->quickSightseeing === null
            ? collect()
            : SighterVerdict::query()
                ->where('quick_sightseeing_id', $formSubmission->quickSightseeing->id)
                ->with('petSightseeing.lostPet')
                ->latest()
                ->get();

        $quickSightseeing = $formSubmission->quickSightseeing;

        return view('admin.quick-sightings.show', [
            'formSubmission' => $formSubmission,
            'sighterVerdicts' => $sighterVerdicts,
            'reunionCandidates' => $quickSightseeing ? $reunionCredit->candidates($quickSightseeing) : collect(),
            'reunionCredited' => $quickSightseeing !== null && $reunionCredit->isCredited($quickSightseeing),
            'payload' => $payload,
            'photos' => $photos,
            'shareMessage' => $shareMessage,
            'seenAtData' => $this->seenAtDetail($payload, $formSubmission),
            'completionTimeData' => $this->completionDetail($payload),
            'exifData' => $exifData,
            'pet' => $this->petDetail($payload),
            'device' => $this->deviceDetail($formSubmission),
            'linked' => $this->linkedDetail($formSubmission),
            'huellarJson' => $huellarDetails ? $this->prettyJson($huellarDetails) : null,
            'visibilityOptions' => SightseeingVisibility::cases(),
            'reviewReasons' => AppReportReason::cases(),
            'review' => $formSubmission->quickSightseeing?->review_status,
            'reviewPending' => $formSubmission->quickSightseeing?->isPendingReview() ?? false,
            'reviewTrusted' => $formSubmission->quickSightseeing?->review_status === SightingReview::Trusted,
            'reviewReason' => AppReportReason::tryFrom((string) $formSubmission->quickSightseeing?->review_reason)?->label(),
            'payloadJson' => $this->prettyJson($payload),
        ]);
    }

    /**
     * @param  array<string, mixed>  $value
     */
    private function prettyJson(array $value): string
    {
        return (string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * How stale the sighting already was by the time it reached us.
     *
     * @param  array<string, mixed>  $payload
     * @return array{formatted: string, timezone: string, diffForHumans: string, label: string, tone: string}|null
     */
    private function seenAtDetail(array $payload, FormSubmission $formSubmission): ?array
    {
        if (! isset($payload['seen_at'])) {
            return null;
        }

        $seenAt = Carbon::parse($payload['seen_at'], 'UTC')->timezone(config('app.timezone'));
        $reportedAt = Carbon::parse($formSubmission->created_at);
        $delay = $seenAt->diffInMinutes($reportedAt);

        return [
            'formatted' => $seenAt->format('d/m/Y H:i'),
            'timezone' => $seenAt->format('T'),
            'diffForHumans' => $seenAt->locale('es')->diffForHumans($reportedAt),
            'label' => match (true) {
                $delay < 60 => '🟢 Muy fresco',
                $delay < 1440 => '🟡 Reciente',
                default => '🔴 Antiguo',
            },
            'tone' => match (true) {
                $delay < 60 => 'success',
                $delay < 1440 => 'warning',
                default => 'error',
            },
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{human: string, label: string, tone: string}|null
     */
    private function completionDetail(array $payload): ?array
    {
        if (! isset($payload['form_completion_time'])) {
            return null;
        }

        $seconds = (int) $payload['form_completion_time'];
        $formatted = intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);

        return [
            'human' => $seconds < 60
                ? $seconds.($seconds === 1 ? ' segundo' : ' segundos')
                : $formatted.' minutos',
            'label' => match (true) {
                $seconds < 60 => '⚡ Velocidad récord',
                $seconds < 120 => '⚡ Súper rápido',
                $seconds < 300 => '✅ Buen tiempo',
                default => '📝 Tomó su tiempo',
            },
            'tone' => match (true) {
                $seconds < 300 => 'success',
                default => 'ghost',
            },
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{species: string, gender: string, description: string}
     */
    private function petDetail(array $payload): array
    {
        return [
            'species' => match ($payload['pet_species'] ?? null) {
                'DOG' => '🐕 Perro',
                'CAT' => '🐈 Gato',
                null => 'No especificado',
                default => (string) $payload['pet_species'],
            },
            'gender' => match ($payload['pet_gender'] ?? null) {
                'M' => 'Macho',
                'F' => 'Hembra',
                'U' => 'Desconocido',
                null => 'No especificado',
                default => (string) $payload['pet_gender'],
            },
            'description' => $payload['description'] ?? 'Sin descripción',
        ];
    }

    /**
     * @return array{name: string, platform: string, browser: string, kind: string}|null
     */
    private function deviceDetail(FormSubmission $formSubmission): ?array
    {
        if (! $formSubmission->user_agent) {
            return null;
        }

        $agent = $formSubmission->parsedAgent();

        return [
            'name' => $agent->device() ?: 'Desconocido',
            'platform' => (string) $agent->platform(),
            'browser' => (string) $agent->browser(),
            'kind' => match (true) {
                $agent->isMobile() => 'Mobile',
                $agent->isTablet() => 'Tablet',
                default => 'Desktop',
            },
        ];
    }

    /**
     * The post this sighting was tied to, flattened for display.
     *
     * @return array<string, mixed>|null
     */
    private function linkedDetail(FormSubmission $formSubmission): ?array
    {
        $sightseeing = $formSubmission->quickSightseeing;
        $post = $sightseeing?->linkedPost;

        if ($sightseeing === null || ! ($post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet)) {
            return null;
        }

        [$kind, $dateLabel, $date] = match (true) {
            $post instanceof SeenPet => ['Avistado', 'Avistado el', $post->seen_at],
            $post instanceof FoundPet => ['Mascota encontrada', 'Encontrada el', $post->found_at],
            default => ['Mascota perdida', 'Perdido el', $post->lost_at],
        };

        return [
            'kind' => $kind,
            'name' => $post->pet_name ?? ($post instanceof SeenPet ? 'Avistado' : 'Sin nombre'),
            'species' => match ($post->species) {
                'DOG' => 'Perro',
                'CAT' => 'Gato',
                default => (string) $post->species,
            },
            'id' => $post->id,
            'dateLabel' => $dateLabel,
            'date' => $date->format('d/m/Y'),
            'area' => $post->location->friendly_area,
            'profileUrl' => route('pet.profile', $post->petable_id),
            'thumbnail' => $post->getThumbnailURL(),
            'linkedAt' => $sightseeing->linked_at?->format('d/m/Y H:i'),
            'linkedBy' => $sightseeing->linkedByUser?->name,
        ];
    }

    /**
     * Generate a human-readable WhatsApp message for sharing
     */
    private function generateWhatsAppMessage(FormSubmission $formSubmission, array $payload, array $photos): string
    {
        // Build natural opening
        $message = '🔵 *Avistamiento de ';

        if (isset($payload['seen_at'])) {
            // Parse UTC timestamp and convert to local timezone (Argentina)
            $seenAt = Carbon::parse($payload['seen_at'], 'UTC')->timezone(config('app.timezone'));
            $message .= $seenAt->format('d/m/y H:i')."hs*\n";
        } else {
            $message .= $formSubmission->created_at->format('d/m/y H:i')."hs*\n";
        }

        // Location prominently near the beginning
        if (isset($payload['manual_location'])) {
            $message .= '📍 Zona: '.$payload['manual_location']."\n\n";
        } elseif (isset($payload['gps_latitude']) && isset($payload['gps_longitude'])) {
            $message .= "📍 Ver ubicación en el mapa\n\n";
        } else {
            $message .= "\n";
        }

        // Species and gender
        $petInfo = '';
        if (isset($payload['pet_species'])) {
            $petInfo .= match ($payload['pet_species']) {
                'DOG' => '🐕 Perro',
                'CAT' => '🐈 Gato',
                default => '🐾 '.ucfirst(strtolower($payload['pet_species']))
            };
        }

        if (isset($payload['pet_gender'])) {
            $gender = match ($payload['pet_gender']) {
                'M' => 'macho',
                'F' => 'hembra',
                default => ''
            };
            if ($gender) {
                $petInfo .= ' '.$gender;
            }
        }

        if ($petInfo) {
            $message .= $petInfo."\n";
        }

        // Description on new line if available
        if (isset($payload['description']) && ! empty(trim($payload['description']))) {
            $message .= "\n".trim($payload['description'])."\n";
        }

        // GPS coordinates as clickable link
        if (isset($payload['gps_latitude']) && isset($payload['gps_longitude'])) {
            $lat = $payload['gps_latitude'];
            $lng = $payload['gps_longitude'];
            $mapsUrl = "https://www.google.com/maps?q={$lat},{$lng}";
            $message .= "\n📍 ".$mapsUrl;
        }

        // Footer
        $message .= "\n\n🇦🇷 Misión Mascota";

        return $message;
    }

    public function generateQuickSightseeing(FormSubmission $formSubmission): RedirectResponse
    {
        if ($formSubmission->type !== 'QS') {
            abort(404);
        }

        if ($formSubmission->quickSightseeing) {
            return redirect()->back()->with('status', 'Este formulario ya tiene un registro de QuickSightseeing asociado.');
        }

        $payload = $formSubmission->getPayload();

        QuickSightseeing::create([
            'seen_at' => isset($payload['seen_at']) ? Carbon::parse($payload['seen_at']) : $formSubmission->created_at,
            'description' => $payload['description'] ?? '',
            'gps_latitude' => $payload['gps_latitude'] ?? null,
            'gps_longitude' => $payload['gps_longitude'] ?? null,
            'gps_accuracy' => $payload['gps_accuracy'] ?? null,
            'manual_location' => $payload['manual_location'] ?? null,
            'species' => $payload['pet_species'] ?? 'DOG',
            'gender' => $payload['pet_gender'] ?? 'U',
            'visibility' => SightseeingVisibility::Auth,
            'form_submission_id' => $formSubmission->id,
            'user_id' => $formSubmission->user_id,
        ]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->log("generó QuickSightseeing para formulario {$formSubmission->event_id}");

        return redirect()->back()->with('status', 'Registro de QuickSightseeing generado exitosamente.');
    }

    public function destroy(FormSubmission $formSubmission, Request $request)
    {
        $this->authorize('delete form submissions');

        // Ensure it's a quick sighting
        if ($formSubmission->type !== 'QS') {
            abort(404);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties([
                'reason' => $validated['reason'],
                'token' => $formSubmission->event_id,
            ])
            ->log("eliminó avistamiento rápido {$formSubmission->event_id} con motivo '{$validated['reason']}'");

        // Optionally delete photos from storage
        if ($request->has('delete_photos') && $request->delete_photos === '1') {
            $folder = 'storage/uploads/'.$formSubmission->event_id;
            if (File::isDirectory(public_path($folder))) {
                File::deleteDirectory(public_path($folder));
                logger()->info("Deleted photos folder: {$folder}");
            }
        }

        // Deleting an account's app sighting counts as rejecting it (AppSightingTrust).
        $quickSightseeing = $formSubmission->quickSightseeing;
        if ($quickSightseeing?->user_id !== null && $quickSightseeing?->review_status !== null) {
            app(AppSightingReview::class)->reject($quickSightseeing, $request->user(), AppReportReason::Other, afterwards: true);
        }

        $formSubmission->delete();

        return redirect()->route('admin.quick-sightings.index')
            ->with('status', 'Avistamiento rápido eliminado exitosamente.');
    }
}
