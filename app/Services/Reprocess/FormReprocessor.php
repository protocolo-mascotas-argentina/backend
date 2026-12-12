<?php

namespace App\Services\Reprocess;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\FormType;

class FormReprocessor
{
    protected $modelMappings = [
        FormType::LOST_DOG->value => LostPet::class,
        FormType::FOUND_DOG->value => FoundPet::class,
        FormType::SEEN_DOG->value => SeenPet::class,
    ];

    public function process(\Closure $processFunction)
    {
        $formSubmissions = FormSubmission::orderBy('created_at', 'desc')->get();

        foreach ($formSubmissions as $formSubmission) {
            if (! isset($this->modelMappings[$formSubmission->type])) {
                continue;
            }

            $modelClass = $this->modelMappings[$formSubmission->type];
            $post = $modelClass::where('token', $formSubmission->event_id)->first();

            if ($post instanceof $modelClass) {
                // Apply the closure to the model instance
                $processFunction($formSubmission, $post);
            }
        }
    }
}
