<?php

namespace App\Http\Requests\API\V1;

use App\Services\PublicApi\AgentPetMatch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class PetMatchRequest extends FormRequest
{
    /**
     * The query a MEIDAM-AR document turned into, once checked.
     *
     * @var array<string, mixed>|null
     */
    private ?array $meidamQuery = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Fetch tools can only send GET, so a query string may carry the colours
     * as one comma-separated value.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('coat_colors'))) {
            $this->merge(['coat_colors' => array_values(array_filter(array_map('trim', explode(',', $this->input('coat_colors')))))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return AgentPetMatch::isMeidam($this->all()) ? [] : AgentPetMatch::rules();
    }

    /**
     * The checked query, from simple codes or from a MEIDAM-AR document.
     *
     * @return array<string, mixed>
     */
    public function matchQuery(): array
    {
        return $this->meidamQuery ?? $this->validated();
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (AgentPetMatch::isMeidam($this->all())) {
                    try {
                        $this->meidamQuery = app(AgentPetMatch::class)->validateMeidam($this->all());
                    } catch (ValidationException $e) {
                        foreach ($e->errors() as $path => $messages) {
                            foreach ($messages as $message) {
                                $validator->errors()->add($path, $message);
                            }
                        }
                    }

                    return;
                }

                if ($validator->errors()->isEmpty() && ($message = app(AgentPetMatch::class)->missingTraits($this->all())) !== null) {
                    $validator->errors()->add('traits', $message);
                }
            },
        ];
    }
}
