<?php

namespace App\View\Components\Pet\V2;

use App\Models\Pet;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Storytelling extends Component
{
    public bool $hasStory;

    public bool $canView;

    public ?string $story;

    public string $title;

    public function __construct(
        public Pet $pet,
        public object $postModel,
    ) {
        $this->story = $postModel->storytelling ?? null;
        $this->hasStory = ! empty($this->story);
        $this->title = $pet->lostPet ? 'Historia del extravío' : 'Historia del hallazgo';
        $this->canView = $this->resolveCanView();
    }

    private function resolveCanView(): bool
    {
        $user = auth()->user();

        if (is_null($user)) {
            return false;
        }

        if ($user->can('view storytelling')) {
            return true;
        }

        $gatherings = $this->postModel->activeGatherings ?? collect();

        return $gatherings->contains(
            fn ($gathering) => $gathering->members->contains('user_id', $user->id)
        );
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.storytelling');
    }
}
