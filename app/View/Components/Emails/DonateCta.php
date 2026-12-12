<?php

namespace App\View\Components\Emails;

use App\Services\Donations\DonationInvitation;
use App\Services\Donations\DonationInvitations;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The small donation ask that closes every user facing email.
 *
 * The inspiration line is drawn per render, so the block stays readable to
 * someone who receives many emails instead of becoming a fixed banner they skip.
 */
class DonateCta extends Component
{
    public ?DonationInvitation $invitation;

    public function __construct(DonationInvitations $invitations)
    {
        $this->invitation = $invitations->random();
    }

    public function shouldRender(): bool
    {
        return $this->invitation !== null;
    }

    public function render(): View|Closure|string
    {
        return view('components.emails.donate-cta');
    }
}
