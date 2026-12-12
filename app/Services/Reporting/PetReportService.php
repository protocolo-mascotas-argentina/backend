<?php

namespace App\Services\Reporting;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReunitedPet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class PetReportService
{
    public function getPets(PetReportFilter $filter): Collection
    {
        [$from, $to] = $filter->dateRange();

        $results = collect();

        if ($filter->isLost()) {
            $lost = LostPet::with(['petable', 'contact', 'location'])
                ->whereBetween('reported_at', [$from, $to])
                ->get()
                ->map(fn ($item) => $this->format($item, 'lost', $from, $to));

            $results = $results->merge($lost);
        }

        if ($filter->isFound()) {
            $found = FoundPet::with(['petable', 'contact', 'location'])
                ->whereBetween('reported_at', [$from, $to])
                ->get()
                ->map(fn ($item) => $this->format($item, 'found', $from, $to));

            $results = $results->merge($found);
        }

        if ($filter->isReunited()) {
            $reunited = ReunitedPet::with(['lost.petable', 'lost.contact', 'lost.location'])
                ->whereBetween('reported_at', [$from, $to])
                ->get()
                ->map(fn ($item) => $this->formatReunited($item));

            $results = $results->merge($reunited);
        }

        return $results->sortBy([
            ['species', 'asc'],
            ['gender', 'asc'],
            [fn ($item) => strtolower(($item['location_city'] ?? '').($item['location_state'] ?? '')), 'asc'],
        ])->values();
    }

    private function formatReunited(ReunitedPet $model): array
    {
        $lost = $model->lost;
        $pet = $lost?->petable;
        $contact = $lost?->contact;
        $location = $lost?->location;

        return [
            'post_id' => $lost?->id,
            'type' => 'reunited',
            'reported_at' => $model->reported_at,
            'reunited_at' => $model->reunited_at,
            'pet_id' => $pet?->id,
            'pet_name' => $model->pet_name ?? $pet?->name,
            'contact' => $contact?->fullname,
            'mobile' => $contact?->getFormattedMobile(),
            'species' => $model->species ?? $pet?->species,
            'gender' => $model->gender ?? $pet?->gender,
            'post_title' => '🐾 Reencuentro: '.($model->pet_name ?? $pet?->name),
            'post_description' => $model->story ?? null,
            'thumbnail_url' => $lost?->thumbnail_url,
            'location_city' => $location?->city,
            'location_state' => $location?->state,
            'story' => $model->story,
        ];
    }

    private function format(Model $model, string $type, $from, $to): array
    {
        $pet = $model->petable;
        $contact = $model->contact;
        $location = $model->location;

        $comments = $pet->comments()
            ->with('commentator')
            ->whereBetween('created_at', [$from, $to])
            ->latest()
            ->get(['id', 'comment', 'created_at', 'user_id']);

        return [
            'post_id' => $model->id,
            'type' => $type,
            'reported_at' => $model->reported_at,
            'pet_id' => $pet->id,
            'pet_name' => $pet->name,
            'contact' => $contact?->fullname,
            'mobile' => $contact?->getFormattedMobile(),
            'species' => $pet->species,
            'gender' => $pet->gender,
            'post_title' => method_exists($model, 'getPostTitle') ? $model->getPostTitle() : null,
            'post_description' => method_exists($model, 'getPostDescription') ? $model->getPostDescription() : null,
            'thumbnail_url' => $model->thumbnail_url,
            'location_city' => $location?->city,
            'location_state' => $location?->state,
            'comments' => $comments->map(function ($comment) {
                return [
                    'username' => $comment?->commentator?->username,
                    'comment' => $comment->comment,
                    'created_at' => $comment->created_at->format('d/m/Y H:i'),
                ];
            }),
        ];
    }
}
