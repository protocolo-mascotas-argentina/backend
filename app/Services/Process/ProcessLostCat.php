<?php

namespace App\Services\Process;

use App\Utils\Enums\Species;

class ProcessLostCat extends ProcessLostCase
{
    protected function species(): Species
    {
        return Species::CAT;
    }
}
