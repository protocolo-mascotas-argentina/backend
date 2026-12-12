<?php

namespace App\Http\Requests;

use App\Models\Message;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReportMessageRequest extends FormRequest
{
    /**
     * Only someone who received the message may report it.
     */
    public function authorize(): bool
    {
        $message = $this->route('message');
        $user = $this->user();

        if (! $message instanceof Message || $user === null || $message->isAuthoredBy($user)) {
            return false;
        }

        return $message->conversation?->participants()->where('user_id', $user->id)->exists() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => 'nullable|string|max:500',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.max' => 'El motivo no puede superar los 500 caracteres.',
        ];
    }
}
