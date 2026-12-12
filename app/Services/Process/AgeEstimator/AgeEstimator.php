<?php

namespace App\Services\Process\AgeEstimator;

use Carbon\Carbon;
use Exception;

class AgeEstimator
{
    private ?Carbon $dateOfBirth = null;

    private ?Carbon $refDate = null;

    public function withRefDate(?Carbon $refDate = null): self
    {
        $this->refDate = $refDate?->copy() ?? Carbon::now();

        return $this;
    }

    public function getRefDate(): Carbon
    {
        return $this->refDate?->copy() ?? Carbon::now()->copy();
    }

    public function calculate(?int $ageMagnitude = null, ?string $ageUnit = null): self
    {
        if (is_null($ageMagnitude)) {
            return $this;
        }

        if (is_null($ageUnit)) {
            return $this;
        }

        $refDate = $this->getRefDate();

        if (! in_array($ageUnit, ['Y', 'M'], true)) {
            throw new Exception('Invalid age unit passed to age estimator');
        }

        if ($ageUnit == 'Y') {
            $petDoB = $refDate->subYears($ageMagnitude);
        }
        if ($ageUnit == 'M') {
            $petDoB = $refDate->subMonths($ageMagnitude);
        }

        $this->dateOfBirth = $petDoB;

        return $this;
    }

    public function estimate(?string $ageRangeCode = 'U'): self
    {
        $refDate = $this->getRefDate();

        switch ($ageRangeCode) {
            case 'P':
                $petDoB = $refDate->subYears(1);
                break;
            case 'Y':
                $petDoB = $refDate->subYears(2);
                break;
            case 'A':
                $petDoB = $refDate->subYears(5);
                break;
            case 'M':
                $petDoB = $refDate->subYears(8);
                break;
            case 'S':
                $petDoB = $refDate->subYears(11);
                break;
            default:
                $petDoB = null;
                break;
        }

        $this->dateOfBirth = $petDoB;

        return $this;
    }

    public function get(): ?Carbon
    {
        return $this->dateOfBirth;
    }
}
