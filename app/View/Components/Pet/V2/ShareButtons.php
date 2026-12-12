<?php

namespace App\View\Components\Pet\V2;

use App\Models\Pet;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ShareButtons extends Component
{
    public string $url;

    public string $text;

    public string $whatsapp;

    public string $telegram;

    public string $facebook;

    public string $twitter;

    public string $email;

    public function __construct(
        public Pet $pet,
        public string $title,
        public string $postType = 'lost',
    ) {
        $this->url = route('pet.profile', $pet);
        $this->text = $this->buildText();

        $encodedUrl = rawurlencode($this->url);
        $encodedText = rawurlencode($this->text);
        $encodedTextUrl = rawurlencode($this->text.' '.$this->url);

        $this->whatsapp = "https://wa.me/?text={$encodedTextUrl}";
        $this->telegram = "https://t.me/share/url?url={$encodedUrl}&text={$encodedText}";
        $this->facebook = "https://www.facebook.com/sharer/sharer.php?u={$encodedUrl}";
        $this->twitter = "https://twitter.com/intent/tweet?text={$encodedText}&url={$encodedUrl}";
        $this->email = 'mailto:?subject='.rawurlencode($this->title)."&body={$encodedTextUrl}";
    }

    private function buildText(): string
    {
        return match ($this->postType) {
            'found' => $this->pet->name
                ? "Ayudá a {$this->pet->name} a reencontrar a su familia en Misión Mascota"
                : 'Ayudá a esta mascota a reencontrar a su familia en Misión Mascota',
            'seen' => 'Vieron a esta mascota. ¿La reconocés? Ayudá a encontrar a su familia en Misión Mascota',
            default => "Ayudá a encontrar a {$this->pet->name} en Misión Mascota",
        };
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.share-buttons');
    }
}
