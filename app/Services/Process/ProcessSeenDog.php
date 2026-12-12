<?php

namespace App\Services\Process;

use App\Utils\Enums\Species;

class ProcessSeenDog extends ProcessSeenCase
{
    protected function species(): Species
    {
        return Species::DOG;
    }
}
