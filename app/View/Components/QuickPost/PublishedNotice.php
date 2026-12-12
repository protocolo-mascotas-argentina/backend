<?php

namespace App\View\Components\QuickPost;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetInstructionSet;
use App\Services\Instructions\PetInstructionService;
use App\Services\QuickPost\UnverifiedPosts;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostType;
use App\Utils\Phone\ArgentinePhone;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * What a family reads right after publishing a quick post, shown only to the
 * account that published it: the phone people will call, read back with a
 * way to fix it; the e-mail still to confirm, if it is; and the team's
 * indications for the case, which no longer stand before "Publicar".
 */
class PublishedNotice extends Component
{
    public bool $visible = false;

    public ?string $phone = null;

    public ?string $phoneDisplay = null;

    public bool $unverified = false;

    public ?string $email = null;

    public ?PetInstructionSet $instructionSet = null;

    public int $hideHours = UnverifiedPosts::HIDE_AFTER_HOURS;

    public function __construct(PetInstructionService $instructions, public FormSubmission $formSubmission)
    {
        $user = Auth::user();

        if ($user === null || ! $formSubmission->isQuickPost() || ! $formSubmission->user()->is($user)) {
            return;
        }

        $this->visible = true;

        $post = $formSubmission->reportable;
        $this->phone = $post instanceof LostPet || $post instanceof FoundPet
            ? data_get($post, 'contact.mobile')
            : $formSubmission->fromPayload('contact_phone');
        $this->phoneDisplay = ArgentinePhone::display($this->phone) ?? $this->phone;
        $this->unverified = ! $user->hasVerifiedEmail();
        $this->email = $user->email;

        $formType = FormType::tryFrom((string) $formSubmission->type);

        if ($formType?->species() !== null) {
            $postType = in_array($formType, [FormType::FOUND_DOG, FormType::FOUND_CAT], true) ? PostType::FOUND : PostType::LOST;
            $this->instructionSet = $instructions->setFor($postType, $formType->species());
        }
    }

    public function render(): View
    {
        return view('components.quick-post.published-notice');
    }
}
