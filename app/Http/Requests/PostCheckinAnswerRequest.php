<?php

namespace App\Http\Requests;

use App\Models\PostCheckin;
use App\Services\Checkin\CheckinQuestionnaire;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PostCheckinAnswerRequest extends FormRequest
{
    /**
     * The link itself is the credential, so anyone holding it may answer.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'answer' => ['required', 'string', Rule::in($this->allowedAnswers())],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'answer.required' => 'Elegí una de las opciones para contarnos cómo sigue el caso.',
            'answer.in' => 'Esa opción no corresponde a este aviso.',
            'note.max' => 'El comentario es demasiado largo (máximo 2000 caracteres).',
        ];
    }

    /**
     * Only the options offered for this post type are acceptable.
     *
     * @return array<int, string>
     */
    private function allowedAnswers(): array
    {
        $checkin = $this->route('postCheckin');

        $post = $checkin instanceof PostCheckin ? $checkin->post : null;

        return $post === null ? [] : app(CheckinQuestionnaire::class)->allowedValues($post);
    }
}
