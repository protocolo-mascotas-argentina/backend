<?php

namespace App\View\Components;

use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Laravolt\Avatar\Facade as Avatar;

/**
 * A person's face, linking to their profile. Private profiles show initials
 * and no link, the same rule the public profile page applies. With
 * `maskPrivate`, a private profile also hides its username, for lists that
 * must not tell who someone is (such as who visited a post).
 */
class UserAvatar extends Component
{
    public function __construct(
        public ?User $user = null,
        public int $size = 48,
        public bool $iconOnly = false,
        public bool $maskPrivate = false,
    ) {}

    public function render(): View|Closure|string
    {
        return view('components.user-avatar');
    }

    public function avatarUrl(): string
    {
        if ($this->user && ! $this->isMasked()) {
            return $this->isViewer() ? $this->user->avatarUrl() : $this->user->publicAvatarUrl();
        }

        return 'data:image/svg+xml;base64,'.base64_encode(Avatar::create($this->displayName())->toSvg());
    }

    public function profileUrl(): ?string
    {
        if (! $this->user?->username || $this->isMasked()) {
            return null;
        }

        return $this->user->hasPublicProfile() || $this->isViewer()
            ? route('user.profile.public', $this->user->username)
            : null;
    }

    public function displayName(): string
    {
        if ($this->isMasked()) {
            return 'Miembro';
        }

        return $this->user->username ?? 'Invitado';
    }

    private function isMasked(): bool
    {
        return $this->maskPrivate && $this->user !== null && ! $this->isViewer() && ! $this->user->hasPublicProfile();
    }

    private function isViewer(): bool
    {
        return $this->user !== null && auth()->id() === $this->user->id;
    }
}
