<?php

namespace App\Services\Feed;

use App\Services\Feed\Formatters\AdoptionFormatter;
use App\Services\Feed\Formatters\BaseActivityFormatter;
use App\Services\Feed\Formatters\CommentFormatter;
use App\Services\Feed\Formatters\HitFormatter;
use App\Services\Feed\Formatters\InfoFormatter;
use App\Services\Feed\Formatters\PetSupportFormatter;
use Spatie\Activitylog\Models\Activity;

class FeedFormatter
{
    public function format(Activity $activity): array
    {
        $formatter = $this->resolveFormatter($activity->log_name);

        return $formatter->format($activity);
    }

    protected function resolveFormatter(string $logName): BaseActivityFormatter
    {
        return match ($logName) {
            'adopciones' => new AdoptionFormatter,
            'comments' => new CommentFormatter,
            'hits' => new HitFormatter,
            'info' => new InfoFormatter,
            'pet-support' => new PetSupportFormatter,
            default => new BaseActivityFormatter,
        };
    }
}
