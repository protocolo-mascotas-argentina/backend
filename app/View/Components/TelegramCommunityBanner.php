<?php

namespace App\View\Components;

use App\Services\Community\CommunityInvites;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;
use Illuminate\View\View;

class TelegramCommunityBanner extends Component
{
    public string $inviteUrl;

    public string $whatsappUrl;

    public bool $visible;

    public bool $hasAccess;

    /**
     * The community invites are only offered to registered users who already
     * run at least one active pet post, since that is who benefits from the
     * automated match and sighting notifications posted in the groups.
     */
    public function __construct(CommunityInvites $invites)
    {
        $isConfigured = $invites->isConfigured();

        $this->hasAccess = $isConfigured && $invites->isEligibleUser(Auth::user());

        // The real invite links are never exposed to viewers without access; guests
        // only see a teaser inviting them to register before they are revealed.
        $this->inviteUrl = $this->hasAccess ? $invites->telegramUrl() : '';
        $this->whatsappUrl = $this->hasAccess ? $invites->whatsappUrl() : '';
        $this->visible = $this->hasAccess || ($isConfigured && Auth::guest());
    }

    public function render(): View
    {
        return view('components.telegram-community-banner');
    }
}
