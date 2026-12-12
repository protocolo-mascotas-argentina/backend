<?php

namespace App\View\Components\Pet\V2;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\SocialGroup;
use App\Services\SocialGroups\FindGroupsForPost;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Community groups (Facebook, WhatsApp, …) that cover this post's area and
 * species, suggested to the family as extra places to spread the word.
 */
class SocialGroups extends Component
{
    /** @var Collection<int, SocialGroup> */
    public Collection $groups;

    public function __construct(public LostPet|FoundPet|SeenPet $post, FindGroupsForPost $finder)
    {
        $this->groups = config('biz.social_groups.enabled', true)
            ? $finder->handle($post)
            : collect();
    }

    public function hasGroups(): bool
    {
        return $this->groups->isNotEmpty();
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.social-groups');
    }
}
