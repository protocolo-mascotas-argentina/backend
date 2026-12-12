<?php

namespace App\Services\Process;

use App\Utils\Enums\Species;

class ProcessFoundCat extends ProcessFoundCase
{
    protected function species(): Species
    {
        return Species::CAT;
    }
}
