<?php

namespace App\Services\Journey;

use App\Contracts\JourneyStepHandler;
use App\Models\JourneyStep;
use Illuminate\Contracts\Container\Container;

/**
 * Resolves the handler behind a step's `action_key`, or null when the step is
 * informational. Instances are memoised because a checklist render asks for the
 * same handful of handlers once per step.
 */
class JourneyStepHandlers
{
    /** @var array<string, JourneyStepHandler|null> */
    private array $resolved = [];

    public function __construct(private Container $container) {}

    public function for(JourneyStep $step): ?JourneyStepHandler
    {
        $key = $step->action_key;

        if ($key === null || $key === '') {
            return null;
        }

        if (! array_key_exists($key, $this->resolved)) {
            $this->resolved[$key] = $this->make($key);
        }

        return $this->resolved[$key];
    }

    private function make(string $key): ?JourneyStepHandler
    {
        /** @var array<string, class-string> $handlers */
        $handlers = config('journey.handlers', []);

        $class = $handlers[$key] ?? null;

        if ($class === null) {
            return null;
        }

        $handler = $this->container->make($class);

        return $handler instanceof JourneyStepHandler ? $handler : null;
    }
}
