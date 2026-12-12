<?php

namespace App\Http\Requests\CaseReview;

use App\Enums\CaseReviewDecision;
use App\Services\CaseReview\CaseReviewProgress;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A batch of slides seen or decided, plus the seconds watched since the last
 * batch. The page sends one every few seconds and when it is hidden.
 */
class RecordCaseReviewMarksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'marks' => 'nullable|array|max:500',
            'marks.*.id' => 'required|integer',
            'marks.*.decision' => 'required|in:'.CaseReviewDecision::Seen->value.','.CaseReviewDecision::Discarded->value,
            'seconds' => 'nullable|integer|min:0|max:'.(CaseReviewProgress::MAX_HEARTBEAT_SECONDS * 10),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'marks.max' => 'Demasiados casos en un solo envío.',
            'marks.*.decision.in' => 'Esa decisión no existe.',
        ];
    }
}
