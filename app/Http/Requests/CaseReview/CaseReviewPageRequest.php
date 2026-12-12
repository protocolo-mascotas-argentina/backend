<?php

namespace App\Http\Requests\CaseReview;

use App\Services\CaseReview\CaseReviewPresenter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * One page of slides for the movie. Access to the case is checked by the
 * controller, which knows the post.
 */
class CaseReviewPageRequest extends FormRequest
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
            'scope' => 'nullable|in:'.CaseReviewPresenter::SCOPE_CURRENT.','.CaseReviewPresenter::SCOPE_LATEST.','.CaseReviewPresenter::SCOPE_ALL,
            'filter' => 'nullable|in:'.CaseReviewPresenter::FILTER_ALL.','.CaseReviewPresenter::FILTER_PENDING.','.CaseReviewPresenter::FILTER_DECISION.','.CaseReviewPresenter::FILTER_SPARED,
            'offset' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:1|max:'.CaseReviewPresenter::MAX_PAGE_SIZE,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scope.in' => 'Elegí repasar todo, la última actualización o todas las actualizaciones.',
            'filter.in' => 'Ese filtro no existe.',
        ];
    }
}
