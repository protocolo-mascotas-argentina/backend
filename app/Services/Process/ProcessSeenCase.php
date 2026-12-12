<?php

namespace App\Services\Process;

use App\Enums\PetPostKind;
use App\Utils\Enums\FormType;
use App\Utils\Enums\InboxChoice;

/**
 * A pet spotted in the street and not retained. The thinnest of the three: no
 * expiry, no contribution, and no photos claimed as portraits — whoever saw the
 * animal was not holding it.
 */
abstract class ProcessSeenCase extends ProcessPetPost
{
    protected function kind(): PetPostKind
    {
        return PetPostKind::Seen;
    }

    protected function acceptsFormTypes(): array
    {
        return [FormType::SEEN_DOG->value, FormType::SEEN_CAT->value];
    }

    protected function attributesFor(array $request): array
    {
        return [
            'inbox_choice' => InboxChoice::YES->value,
        ];
    }

    protected function attachesPhotos(): bool
    {
        return false;
    }
}
