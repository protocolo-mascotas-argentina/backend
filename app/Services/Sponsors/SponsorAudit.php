<?php

namespace App\Services\Sponsors;

use Illuminate\Database\Eloquent\Model;

/**
 * Material administrative changes are written to the platform activity log
 * under a dedicated log name, with a minimal before/after change set.
 */
class SponsorAudit
{
    public const LOG_NAME = 'sponsors';

    /**
     * @param  array<string, mixed>  $changes
     */
    public function record(Model $subject, string $action, array $changes = []): void
    {
        activity(self::LOG_NAME)
            ->performedOn($subject)
            ->causedBy(auth()->user())
            ->withProperties($changes)
            ->log($action);
    }

    /**
     * @param  array<int, string>  $attributes
     * @return array{before: array<string, mixed>, after: array<string, mixed>}
     */
    public function diff(Model $subject, array $attributes): array
    {
        $before = [];
        $after = [];

        foreach ($attributes as $attribute) {
            $original = $subject->getOriginal($attribute);
            $current = $subject->getAttribute($attribute);

            if ($original == $current) {
                continue;
            }

            $before[$attribute] = $this->scalar($original);
            $after[$attribute] = $this->scalar($current);
        }

        return ['before' => $before, 'after' => $after];
    }

    private function scalar(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return $value;
    }
}
