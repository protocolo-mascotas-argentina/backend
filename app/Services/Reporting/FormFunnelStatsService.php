<?php

namespace App\Services\Reporting;

use App\Enums\FormFunnelStage;
use App\Enums\FormFunnelVariant;
use App\Models\FormFunnelEvent;
use App\Services\Forms\FormFunnel;
use App\Utils\Enums\FormType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Reads the funnel written by {@see FormFunnel} and turns it into the numbers
 * the admin page shows: how many families opened a lost or found form, how far
 * they got, which question stopped them and how many published.
 *
 * Counted by cohort: a form belongs to the day it was opened, so a family who
 * opens on the last day of the window and publishes the next morning still
 * counts as a conversion instead of as an abandon.
 */
class FormFunnelStatsService
{
    /** @var list<int> */
    public const PERIODS = [7, 30, 90];

    public const KINDS = ['all', 'lost', 'found'];

    /**
     * How many questions to list under each step.
     */
    private const TOP_BLOCKERS = 5;

    /**
     * @return array{
     *     days: int,
     *     kind: string,
     *     since: Carbon,
     *     variants: list<array{
     *         variant: FormFunnelVariant,
     *         label: string,
     *         opened: int,
     *         resumed: int,
     *         submitted: int,
     *         conversion: float,
     *         review: list<array{stage: FormFunnelStage, label: string, count: int}>,
     *         steps: list<array{step: string, label: string, reached: int, share: float, blockers: list<array{field: string, count: int}>}>
     *     }>
     * }
     */
    public function forPeriod(int $days, string $kind = 'all'): array
    {
        $days = in_array($days, self::PERIODS, true) ? $days : 30;
        $kind = in_array($kind, self::KINDS, true) ? $kind : 'all';
        $since = Carbon::now()->subDays($days)->startOfDay();

        $counts = $this->cohort($since, $kind)
            ->selectRaw('variant, stage, step, field, count(*) as total')
            ->groupBy('variant', 'stage', 'step', 'field')
            ->get();

        $variants = [];

        foreach (FormFunnelVariant::cases() as $variant) {
            $rows = $counts->where('variant', $variant);
            $opened = (int) $rows->where('stage', FormFunnelStage::Opened)->sum('total');

            if ($opened === 0) {
                continue;
            }

            $submitted = (int) $rows->where('stage', FormFunnelStage::Submitted)->sum('total');

            $steps = [];
            foreach (FormTimingStatsService::STEP_LABELS as $step => $label) {
                $reached = (int) $rows->where('stage', FormFunnelStage::StepReached)->where('step', $step)->sum('total');

                if ($reached === 0) {
                    continue;
                }

                $steps[] = [
                    'step' => $step,
                    'label' => $label,
                    'reached' => $reached,
                    'share' => round($reached / $opened * 100, 1),
                    'blockers' => $rows->where('stage', FormFunnelStage::StepBlocked)
                        ->where('step', $step)
                        ->sortByDesc('total')
                        ->take(self::TOP_BLOCKERS)
                        ->map(fn (FormFunnelEvent $row) => ['field' => $row->field, 'count' => (int) $row->getAttribute('total')])
                        ->values()
                        ->all(),
                ];
            }

            $variants[] = [
                'variant' => $variant,
                'label' => $variant->label(),
                'opened' => $opened,
                'resumed' => (int) $rows->where('stage', FormFunnelStage::Resumed)->sum('total'),
                'submitted' => $submitted,
                'conversion' => round($submitted / $opened * 100, 1),
                'review' => $variant === FormFunnelVariant::Quick
                    ? array_map(fn (FormFunnelStage $stage) => [
                        'stage' => $stage,
                        'label' => $stage->label(),
                        'count' => (int) $rows->where('stage', $stage)->sum('total'),
                    ], FormFunnelStage::quickReview())
                    : [],
                'steps' => $steps,
            ];
        }

        return [
            'days' => $days,
            'kind' => $kind,
            'since' => $since,
            'variants' => $variants,
        ];
    }

    /**
     * Every row of the forms opened since the given moment.
     *
     * @return Builder<FormFunnelEvent>
     */
    private function cohort(Carbon $since, string $kind): Builder
    {
        $opened = FormFunnelEvent::query()
            ->select('event_id')
            ->where('stage', FormFunnelStage::Opened)
            ->where('occurred_at', '>=', $since);

        $formTypes = match ($kind) {
            'lost' => [FormType::LOST_DOG, FormType::LOST_CAT],
            'found' => [FormType::FOUND_DOG, FormType::FOUND_CAT],
            default => null,
        };

        return FormFunnelEvent::query()
            ->whereIn('event_id', $opened)
            ->when($formTypes !== null, fn (Builder $query) => $query->whereIn('form_type', $formTypes));
    }
}
