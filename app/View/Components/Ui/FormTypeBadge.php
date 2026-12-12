<?php

namespace App\View\Components\Ui;

use App\Utils\Enums\FormType;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class FormTypeBadge extends Component
{
    public ?FormType $formType;

    /**
     * Submissions store the raw two letter form code, so accept both the string
     * and the enum and normalise here.
     */
    public function __construct(FormType|string|null $type = null)
    {
        $this->formType = $type instanceof FormType
            ? $type
            : FormType::tryFrom((string) $type);
    }

    public function render(): View|Closure|string
    {
        return view('components.ui.form-type-badge');
    }
}
