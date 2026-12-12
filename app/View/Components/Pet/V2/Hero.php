<?php

namespace App\View\Components\Pet\V2;

use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Media\MediaGate;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Hero extends Component
{
    public Collection $gallery;

    public string $statusLabel;

    public string $statusClasses;

    public bool $isAuth;

    /**
     * Shown on the photo only: a family's offer, never a finder's preference,
     * and not once the pet is home.
     */
    public bool $offersReward;

    public bool $isSupported;

    public int $supportsCount;

    public int $commentsCount;

    public Collection $previewComments;

    public string $shareText;

    public string $shareUrl;

    public function __construct(
        public Pet $pet,
        public object $postModel,
        public Collection $images,
        public bool $reunited,
        public string $postType,
        public string $title,
    ) {
        $this->gallery = $this->buildGallery();

        if ($reunited) {
            $this->statusLabel = '¡Reencuentro! 💕';
            $this->statusClasses = 'bg-green-500 text-white';
        } elseif ($postType === 'found') {
            $this->statusLabel = 'Busca a su familia';
            $this->statusClasses = 'bg-emerald-500 text-white';
        } elseif ($postType === 'seen') {
            $this->statusLabel = 'Avistado';
            $this->statusClasses = 'bg-blue-500 text-white';
        } else {
            $this->statusLabel = 'Se busca';
            $this->statusClasses = 'bg-red-500 text-white';
        }

        $this->offersReward = ! $reunited && $postModel instanceof LostPet && $postModel->offersReward();

        $user = auth()->user();
        $this->isAuth = ! is_null($user);
        $this->isSupported = $this->isAuth && $postModel->isSupportedBy($user);
        $this->supportsCount = (int) ($postModel->supports_count ?? 0);

        $this->commentsCount = $pet->loadMissing('comments.commentator.profile.media')->comments->count();
        $this->previewComments = $pet->comments
            ->sortByDesc(fn ($comment) => [$comment->created_at->timestamp, $comment->id])
            ->take(2)
            ->values();

        $this->shareText = match ($postType) {
            'found' => $pet->name
                ? "Ayudá a {$pet->name} a reencontrar a su familia en Misión Mascota"
                : 'Ayudá a esta mascota a reencontrar a su familia en Misión Mascota',
            'seen' => 'Vieron a esta mascota. ¿La reconocés? Ayudá a encontrar a su familia en Misión Mascota',
            default => "Ayudá a encontrar a {$pet->name} en Misión Mascota",
        };
        $this->shareUrl = route('pet.profile', $pet);
    }

    private function buildGallery(): Collection
    {
        $gate = app(MediaGate::class);

        $gallery = $this->images
            ->map(fn (Media $media): string => $gate->url($media, 'optimized'))
            ->filter()
            ->values();

        if ($gallery->isEmpty() && $this->postModel->getPictureURL()) {
            return collect([$this->postModel->getPictureURL()]);
        }

        return $gallery;
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.hero');
    }
}
