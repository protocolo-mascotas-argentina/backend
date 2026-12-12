<?php

namespace App\Services\Process;

use App\Utils\Enums\Species;

class ProcessSeenCat extends ProcessSeenCase
{
    protected function species(): Species
    {
        return Species::CAT;
    }
}
