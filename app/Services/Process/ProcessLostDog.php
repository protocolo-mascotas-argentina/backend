<?php

namespace App\Services\Process;

use App\Utils\Enums\Species;

class ProcessLostDog extends ProcessLostCase
{
    protected function species(): Species
    {
        return Species::DOG;
    }
}
