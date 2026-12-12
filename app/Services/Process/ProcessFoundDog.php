<?php

namespace App\Services\Process;

use App\Utils\Enums\Species;

class ProcessFoundDog extends ProcessFoundCase
{
    protected function species(): Species
    {
        return Species::DOG;
    }
}
