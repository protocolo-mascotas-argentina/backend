<?php

namespace App\Utils\Factories;

use App\Services\Process\ProcessCredential;
use App\Services\Process\ProcessFoundCat;
use App\Services\Process\ProcessFoundDog;
use App\Services\Process\ProcessLostCat;
use App\Services\Process\ProcessLostDog;
use App\Services\Process\ProcessSeenCat;
use App\Services\Process\ProcessSeenDog;
use App\Services\Process\ProcessSeenPet;
use App\Utils\Enums\FormType;
use Illuminate\Support\Facades\App;

// use InvalidArgumentException;

class ProcessFactory
{
    public static function make(string $formType)
    {
        return match ($formType) {
            FormType::LOST_DOG->value => App::make(ProcessLostDog::class),
            FormType::FOUND_DOG->value => App::make(ProcessFoundDog::class),
            FormType::SEEN_DOG->value => App::make(ProcessSeenDog::class),
            FormType::LOST_CAT->value => App::make(ProcessLostCat::class),
            FormType::FOUND_CAT->value => App::make(ProcessFoundCat::class),
            FormType::SEEN_CAT->value => App::make(ProcessSeenCat::class),
            FormType::CREDENTIAL_DOG->value, FormType::CREDENTIAL_CAT->value => App::make(ProcessCredential::class),
            FormType::SEEN_PET->value => App::make(ProcessSeenPet::class),
            default => null,
        };
    }
}
