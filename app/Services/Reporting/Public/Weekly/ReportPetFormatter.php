<?php

namespace App\Services\Reporting\Public\Weekly;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\QuickSightseeing;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Carbon\Carbon;

class ReportPetFormatter
{
    public function format(object $post, Carbon $from, Carbon $to): object
    {
        // Add status label and badge
        $post->status_label = $this->getStatusLabel($post->status);
        $post->status_badge = $this->getStatusBadge($post->status);
        $post->status_color = $this->getStatusColor($post->status);

        // Check if pet was reported during this week
        $post->is_new_case = false;
        if ($post->reported_at) {
            $reportedAt = $post->reported_at instanceof Carbon
                ? $post->reported_at
                : Carbon::parse($post->reported_at);
            $post->is_new_case = $reportedAt->between($from, $to);
        }

        // Load approved comments from the date range
        // Comments are on the Pet model (petable) via BeyondCode's HasComments trait
        $post->comments = $post->petable?->comments()
            // ->where('is_approved', true)
            ->whereBetween('created_at', [$from, $to])
            ->with('commentator')
            ->orderBy('created_at', 'asc')
            ->get() ?? collect();

        // Check if pet has activity during the report range
        $post->has_activity = $this->hasActivityInRange($post, $from, $to);

        $post->activities = collect();

        $post->report_code = 'MMN '.str_pad($post->petable_id ?? '???', 6, '0', STR_PAD_LEFT);

        $eventDate = null;

        if ($post instanceof LostPet && ! empty($post->lost_at)) {
            $eventDate = $post->lost_at instanceof Carbon ? $post->lost_at : Carbon::parse($post->lost_at);
        } elseif ($post instanceof FoundPet && ! empty($post->found_at)) {
            $eventDate = $post->found_at instanceof Carbon ? $post->found_at : Carbon::parse($post->found_at);
        } elseif ($post instanceof SeenPet && ! empty($post->seen_at)) {
            $eventDate = $post->seen_at instanceof Carbon ? $post->seen_at : Carbon::parse($post->seen_at);
        } elseif ($post instanceof ReunitedPet && ! empty($post->reunited_at)) {
            $eventDate = $post->reunited_at instanceof Carbon ? $post->reunited_at : Carbon::parse($post->reunited_at);
        }

        $post->event_date = $eventDate;

        if ($post->created_at instanceof Carbon && $post->created_at->between($from, $to)) {
            $typeLabel = match (true) {
                $post instanceof LostPet => 'perdido, buscado',
                $post instanceof FoundPet => 'encontrado, se busca a su familia',
                $post instanceof SeenPet => 'avistado',
                $post instanceof ReunitedPet => 'reencuentro',
                default => 'publicación',
            };

            $speciesLabel = match (Species::tryFrom($post->species)) {
                Species::DOG => 'perro',
                Species::CAT => 'gato',
                default => 'mascota',
            };

            $post->activities->push((object) [
                'description' => "Ingresó la publicación de {$speciesLabel} {$typeLabel}",
                'created_at' => $post->created_at,
                'is_entry' => true,
            ]);
        }

        return $post;
    }

    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            PostStatus::ACTIVE->value => 'Búsqueda Activa',
            PostStatus::REUNITED->value => 'Reencuentro',
            PostStatus::ADOPTED->value => 'Adoptada',
            PostStatus::DECEASED->value => 'Fallecida',
            PostStatus::DESISTED->value => 'Desiste',
            PostStatus::EXPIRED->value => 'Vencida',
            PostStatus::UNREACHABLE->value => 'No contactable',
            default => 'Estado desconocido',
        };
    }

    private function getStatusBadge(string $status): string
    {
        return match ($status) {
            PostStatus::ACTIVE->value => '🔴',
            PostStatus::REUNITED->value => '💚',
            PostStatus::ADOPTED->value => '💙',
            PostStatus::DECEASED->value => '🖤',
            PostStatus::DESISTED->value => '⚪',
            PostStatus::EXPIRED->value => '⏱️',
            PostStatus::UNREACHABLE->value => '📵',
            default => '❓',
        };
    }

    private function getStatusColor(string $status): string
    {
        return match ($status) {
            PostStatus::ACTIVE->value => '#dc2626',
            PostStatus::REUNITED->value => '#16a34a',
            PostStatus::ADOPTED->value => '#2563eb',
            PostStatus::DECEASED->value => '#1f2937',
            PostStatus::DESISTED->value => '#6b7280',
            PostStatus::EXPIRED->value => '#ea580c',
            PostStatus::UNREACHABLE->value => '#9333ea',
            default => '#64748b',
        };
    }

    /**
     * Check if pet has activity during the report range
     * Activity = created, updated, or has comments during the range
     */
    private function hasActivityInRange(object $post, Carbon $from, Carbon $to): bool
    {
        // Check if created during range
        if ($post->created_at instanceof Carbon && $post->created_at->between($from, $to)) {
            return true;
        }

        // Check if updated during range
        if ($post->updated_at instanceof Carbon && $post->updated_at->between($from, $to)) {
            return true;
        }

        // Check if has comments during range (already loaded in format method)
        if ($post->comments && $post->comments->isNotEmpty()) {
            return true;
        }

        return false;
    }

    /**
     * Format a QuickSightseeing for the weekly report
     * QuickSightseeings have a different structure than traditional posts
     */
    public function formatQuickSightseeing(QuickSightseeing $sighting, Carbon $from, Carbon $to): object
    {
        $formatted = (object) [
            'id' => $sighting->id,
            'species' => $sighting->species,
            'gender' => $sighting->gender,
            'description' => $sighting->description,
            'seen_at' => $sighting->seen_at,
            'created_at' => $sighting->created_at,
            'updated_at' => $sighting->updated_at,
            'location_string' => $sighting->getLocationString(),
            'photo_url' => $sighting->getPrimaryPhotoUrl(),
            'is_linked' => $sighting->isLinked(),
            'user' => $sighting->user,
        ];

        // Check if created during this week
        $formatted->is_new_case = $sighting->created_at instanceof Carbon
            && $sighting->created_at->between($from, $to);

        // QuickSightseeings don't have comments (they're simple reports)
        $formatted->comments = collect();

        // Check activity (created or updated during range)
        $formatted->has_activity = ($sighting->created_at instanceof Carbon && $sighting->created_at->between($from, $to))
            || ($sighting->updated_at instanceof Carbon && $sighting->updated_at->between($from, $to));

        // Add activity log
        $formatted->activities = collect();
        if ($sighting->created_at instanceof Carbon && $sighting->created_at->between($from, $to)) {
            $speciesLabel = match (Species::tryFrom($sighting->species)) {
                Species::DOG => 'perro',
                Species::CAT => 'gato',
                default => 'mascota',
            };

            $formatted->activities->push((object) [
                'description' => "Ingresó avistamiento rápido de {$speciesLabel}",
                'created_at' => $sighting->created_at,
                'is_entry' => true,
            ]);
        }

        if ($sighting->isLinked() && $sighting->linked_at instanceof Carbon && $sighting->linked_at->between($from, $to)) {
            $formatted->activities->push((object) [
                'description' => 'Vinculado a publicación',
                'created_at' => $sighting->linked_at,
                'is_entry' => false,
            ]);
        }

        $formatted->report_code = 'QS-'.str_pad($sighting->id, 6, '0', STR_PAD_LEFT);
        $formatted->event_date = $sighting->seen_at;

        // Add a simple location object for consistency with other reports
        $formatted->location = (object) [
            'city' => null,
            'state' => null,
            'friendly_area' => $sighting->getLocationString(),
        ];

        return $formatted;
    }
}
