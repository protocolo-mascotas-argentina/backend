<?php

namespace App\Services\Dashboard;

use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Activity;

/**
 * Real data behind the moderation dashboard panel.
 *
 * Counts mirror the queries the corresponding admin screens use, so a number
 * here always matches what the moderator finds after clicking through.
 */
class ModeratorPanel
{
    protected const STATS_TTL = 60;

    protected const QUEUE_LIMIT = 6;

    protected const EXPIRING_LIMIT = 5;

    protected const ACTIVITY_LIMIT = 6;

    /**
     * @return array{
     *     stats: array<int, array{label: string, value: string, hint: string, icon: string, tone: string}>,
     *     queue: array<int, array<string, mixed>>,
     *     expiring: array<int, array<string, mixed>>,
     *     activity: array<int, array<string, mixed>>
     * }
     */
    public function for(User $user): array
    {
        $counts = $this->counts();

        return [
            'stats' => [
                [
                    'label' => 'Formularios pendientes',
                    'value' => (string) $counts['pending'],
                    'hint' => 'sin procesar',
                    'icon' => 'inbox',
                    'tone' => 'warning',
                ],
                [
                    'label' => 'Formularios trabados',
                    'value' => (string) $counts['stuck'],
                    'hint' => 'el proceso automático se dio por vencido',
                    'icon' => 'warning',
                    'tone' => $counts['stuck'] > 0 ? 'error' : 'neutral',
                ],
                [
                    'label' => 'Reencuentros a confirmar',
                    'value' => (string) $counts['reunions'],
                    'hint' => 'esperando validación',
                    'icon' => 'heart',
                    'tone' => 'success',
                ],
                [
                    'label' => 'Recordatorios por enviar',
                    'value' => (string) $counts['expiring'],
                    'hint' => 'publicaciones vencidas sin aviso',
                    'icon' => 'clock',
                    'tone' => 'info',
                ],
            ],
            'queue' => $this->queue(),
            'expiring' => $this->expiring(),
            'activity' => $user->can('view system activity') ? $this->activity() : [],
        ];
    }

    /**
     * @return array{pending: int, stuck: int, reunions: int, expiring: int}
     */
    protected function counts(): array
    {
        return Cache::remember('dashboard:moderator:counts', self::STATS_TTL, fn (): array => [
            'pending' => FormSubmission::query()->whereNull('reportable_id')->count(),

            'stuck' => FormSubmission::query()
                ->whereNull('reportable_id')
                ->where('process_count', '>', 2)
                ->count(),

            'reunions' => FormSubmission::query()
                ->where('type', FormType::REUNITED_PET->value)
                ->whereNull('reportable_id')
                ->count(),

            'expiring' => $this->pendingRemindersQuery()->count(),
        ]);
    }

    /**
     * Oldest submissions auto-processing has not turned into a post yet.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function queue(): array
    {
        return FormSubmission::query()
            ->whereNull('reportable_id')
            ->orderBy('created_at')
            ->limit(self::QUEUE_LIMIT)
            ->get()
            ->map(fn (FormSubmission $submission): array => [
                'type' => $this->typeLabel($submission->type),
                'tone' => $this->typeTone($submission->type),
                'reference' => $submission->event_id,
                'wait' => $submission->created_at?->diffForHumans() ?? '',
                'attempts' => (int) $submission->process_count,
                'stuck' => (int) $submission->process_count > 2,
                'url' => $this->submissionUrl($submission),
            ])
            ->all();
    }

    /**
     * Expired posts still waiting for their reminder email.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function expiring(): array
    {
        return $this->pendingRemindersQuery()
            ->with(['petable', 'location'])
            ->orderBy('expires_at')
            ->limit(self::EXPIRING_LIMIT)
            ->get()
            ->map(fn (LostPet $post): array => [
                'title' => $post->pet_name ?: 'Mascota sin nombre',
                'meta' => collect([
                    $post->location?->friendly_area,
                    $post->expires_at ? 'venció el '.$post->expires_at->format('d/m/Y') : null,
                ])->filter()->implode(' · '),
                'url' => route('pet.profile', $post->petable_id),
            ])
            ->all();
    }

    /**
     * Same definition as the `pending` filter in ExpiryRemindersController.
     *
     * @return Builder<LostPet>
     */
    protected function pendingRemindersQuery(): Builder
    {
        return LostPet::query()
            ->where('status', PostStatus::ACTIVE->value)
            ->where('expires_at', '<', now())
            ->where('expires_at', '>=', now()->subDays(15))
            ->whereNull('expiry_reminder_sent_at')
            ->where(function (Builder $query): void {
                $query->whereHas('user', fn (Builder $user): Builder => $user->whereNotNull('email'))
                    ->orWhereHas('contact', fn (Builder $contact): Builder => $contact->whereNotNull('email'));
            });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function activity(): array
    {
        return Activity::query()
            ->with('causer')
            ->latest()
            ->limit(self::ACTIVITY_LIMIT)
            ->get()
            ->map(fn (Activity $entry): array => [
                'title' => trim(($entry->causer?->name ? $entry->causer->name.' ' : '').$entry->description),
                'meta' => $entry->created_at?->diffForHumans() ?? '',
            ])
            ->all();
    }

    protected function submissionUrl(FormSubmission $submission): string
    {
        return match ($submission->type) {
            'QS' => route('admin.quick-sightings.show', $submission),
            FormType::REUNITED_PET->value => route('admin.reunited.index'),
            default => route('admin.submissions.index'),
        };
    }

    protected function typeLabel(?string $type): string
    {
        return match ($type) {
            FormType::LOST_DOG->value, FormType::LOST_CAT->value => 'Perdido',
            FormType::FOUND_DOG->value, FormType::FOUND_CAT->value => 'Encontrado',
            FormType::SEEN_DOG->value, FormType::SEEN_CAT->value, FormType::SEEN_PET->value => 'Avistado',
            FormType::REUNITED_DOG->value, FormType::REUNITED_CAT->value, FormType::REUNITED_PET->value => 'Reencuentro',
            FormType::CREDENTIAL_DOG->value, FormType::CREDENTIAL_CAT->value => 'Credencial',
            'QS' => 'Avistamiento rápido',
            default => $type ?? 'Sin tipo',
        };
    }

    protected function typeTone(?string $type): string
    {
        return match ($type) {
            FormType::LOST_DOG->value, FormType::LOST_CAT->value => 'error',
            FormType::FOUND_DOG->value, FormType::FOUND_CAT->value => 'success',
            FormType::SEEN_DOG->value, FormType::SEEN_CAT->value, FormType::SEEN_PET->value, 'QS' => 'info',
            FormType::REUNITED_DOG->value, FormType::REUNITED_CAT->value, FormType::REUNITED_PET->value => 'secondary',
            default => 'neutral',
        };
    }
}
