<?php

namespace App\Services\Instagram;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\QuickSearch\PiiRedactor;
use App\Services\QuickSearch\QuickSearchVocabulary;
use App\Utils\Enums\Collar;
use App\Utils\Enums\Gender;
use App\Utils\Enums\IdTag;
use App\Utils\Enums\PostStatus;
use App\Utils\Instagram\InstagramHandle;
use Illuminate\Support\Str;

/**
 * Writes the Instagram caption for one case in plain Spanish: what happened,
 * where and when, what the animal looks like and where to read the rest.
 *
 * Only public data goes in. Accessory details stay behind the public
 * accessors, the free-text description loses any phone or email, and the
 * author's Instagram handle is mentioned only when the post already shows its
 * contact details to everyone.
 */
class InstagramCaption
{
    private const MAX_LENGTH = 2200;

    private const DESCRIPTION_LENGTH = 600;

    public function __construct(
        private QuickSearchVocabulary $vocabulary,
        private PiiRedactor $redactor,
    ) {}

    public function build(LostPet|FoundPet|SeenPet $post): string
    {
        /** @var Pet $pet */
        $pet = $post->petable;
        $pet->viewedThrough($post);

        $words = new CaptionWords($post->kind(), $pet->gender === 'F');

        $blocks = [
            $this->header($pet, $words).' '.$this->opening($post, $pet, $words),
            $this->looks($pet, $words),
            $this->description($pet),
            $this->callToAction($post, $pet, $words),
            $this->mention($post, $words),
            $this->hashtags($post, $pet, $post->kind()),
        ];

        $caption = implode("\n\n", array_filter($blocks));

        return Str::limit($caption, self::MAX_LENGTH - 3, '...');
    }

    /**
     * The family's Instagram, only when they agreed to have it named.
     */
    public function mentionableHandle(LostPet|FoundPet|SeenPet $post): ?string
    {
        if (! $post->allowsInstagramMention() || $post->status !== PostStatus::ACTIVE->value) {
            return null;
        }

        return InstagramHandle::normalize($post->contact->instagram);
    }

    /**
     * Red, green or blue for lost, found or seen, then the animal's face and,
     * when known, its sex.
     */
    private function header(Pet $pet, CaptionWords $words): string
    {
        $circle = match ($words->kind) {
            PetPostKind::Lost => '🔴',
            PetPostKind::Found => '🟢',
            PetPostKind::Seen => '🔵',
        };

        $face = match ($this->vocabulary->species($pet->species)) {
            'perro' => '🐶',
            'gato' => '🐱',
            default => '🐾',
        };

        $gender = in_array($pet->gender, [Gender::MALE->value, Gender::FEMALE->value], true) ? $pet->getGenderEmoji() : '';

        return $circle.$face.$gender;
    }

    /**
     * "Buscamos a Toby. Se perdió el 3 de noviembre en Villa Luzuriaga, La
     * Matanza, Buenos Aires." / "¿Conocés a esta perra? La encontraron el 3 de
     * noviembre en ... y está a resguardo, esperando a su familia."
     */
    private function opening(LostPet|FoundPet|SeenPet $post, Pet $pet, CaptionWords $words): string
    {
        $name = trim((string) $pet->name);

        $question = match ($words->kind) {
            PetPostKind::Lost => $name !== '' ? "Buscamos a {$name}." : 'Buscamos a '.$words->this($this->speciesNoun($pet, $words)).'.',
            default => '¿Conocés a '.$words->this($this->speciesNoun($pet, $words)).'?',
        };

        $date = $post->occurredAt();
        $when = $date === null ? null : 'el '.$date->translatedFormat($date->isCurrentYear() ? 'j \d\e F' : 'j \d\e F \d\e Y');

        $place = array_values(array_unique(array_filter([$post->location->zone, $post->location->city, $post->location->state])));
        $where = $place === [] ? null : 'en '.implode(', ', $place);

        $happened = match ($words->kind) {
            PetPostKind::Lost => 'Se perdió',
            PetPostKind::Found => ucfirst($words->object()).' encontraron',
            PetPostKind::Seen => ucfirst($words->object()).' vieron',
        };

        $sentence = implode(' ', array_filter([$happened, $when, $where]));

        if ($words->kind === PetPostKind::Found) {
            $sentence .= ' y está a resguardo, esperando a su familia';
        }

        return $question.' '.$sentence.'.';
    }

    /**
     * "Es un perro mestizo de porte mediano y pelo corto, de color negro y
     * blanco. Tiene collar y chapita."
     */
    private function looks(Pet $pet, CaptionWords $words): string
    {
        $breed = mb_strtolower(trim((string) $pet->breed));
        $breedText = match (true) {
            $breed === '' => null,
            str_starts_with($breed, 'mestiz') => $words->female ? 'mestiza' : 'mestizo',
            default => " {$breed}",
        };

        $build = array_values(array_filter([
            $this->vocabulary->size($pet->size),
            $this->vocabulary->coatLength($pet->coat_length),
        ]));

        $sentence = implode(' ', array_filter([
            'Es '.$words->article($noun = $this->speciesNoun($pet, $words)).' '.$noun,
            $breedText,
            $build === [] ? null : 'de '.$this->joinNatural($build),
        ]));

        $colors = array_values(array_unique(array_filter(array_map(
            fn (?string $hex): ?string => $this->vocabulary->color($hex),
            [$pet->coat_color_1, $pet->coat_color_2, $pet->coat_color_3]
        ))));

        if ($colors !== []) {
            $sentence .= ', de color '.$this->joinNatural($colors);
        }

        $sentences = [$sentence.'.'];

        $accessories = array_values(array_filter([
            $pet->collar === Collar::YES->value
                ? trim('collar '.($this->vocabulary->color($pet->publicCollarColor()) ?? ''))
                : null,
            $pet->idtag === IdTag::YES->value ? 'chapita' : null,
        ]));

        if ($accessories !== []) {
            $sentences[] = 'Tiene '.$this->joinNatural($accessories).'.';
        }

        return implode(' ', $sentences);
    }

    private function description(Pet $pet): ?string
    {
        $text = trim($this->redactor->redact(strip_tags((string) $pet->description)));

        return $text === '' ? null : Str::limit($text, self::DESCRIPTION_LENGTH);
    }

    private function callToAction(LostPet|FoundPet|SeenPet $post, Pet $pet, CaptionWords $words): string
    {
        $ask = $words->kind === PetPostKind::Lost
            ? 'Si '.$words->object().' viste o sabés algo, buscá el caso '.$pet->reference().' en '.config('biz.site_host').' (enlace en la bio).'
            : 'Si es '.$words->yours().' o conocés a su familia, buscá el caso '.$pet->reference().' en '.config('biz.site_host').' (enlace en la bio).';

        return $ask;
    }

    private function mention(LostPet|FoundPet|SeenPet $post, CaptionWords $words): ?string
    {
        $handle = $this->mentionableHandle($post);

        if ($handle === null) {
            return null;
        }

        $who = match ($words->kind) {
            PetPostKind::Lost => 'a su familia',
            PetPostKind::Found => 'a quien '.$words->object().' encontró',
            PetPostKind::Seen => 'a quien '.$words->object().' vio',
        };

        return "También podés escribirle {$who} en @{$handle}.";
    }

    /**
     * The comment left on our post once the case is reunited. Captions cannot
     * be edited, so this is how followers learn the news; the wording varies
     * by case so Meta does not read a run of them as spam.
     */
    public function reunionComment(Pet $pet): string
    {
        $words = new CaptionWords(PetPostKind::Lost, $pet->gender === 'F');
        $name = trim((string) $pet->name);
        $subject = $name !== '' ? $name : $words->this($this->speciesNoun($pet, $words));
        $opening = $name !== '' ? $name : ucfirst($subject);

        return match ($pet->id % 3) {
            0 => "¡{$opening} ya está en casa! Gracias a todos los que compartieron y estuvieron atentos.",
            1 => "Buenas noticias: {$subject} volvió con su familia. Gracias por compartir, cada difusión suma.",
            default => "¡Reencuentro! {$opening} ya está otra vez con su familia. Gracias a todos por la ayuda.",
        };
    }

    private function speciesNoun(Pet $pet, CaptionWords $words): string
    {
        return match ($this->vocabulary->species($pet->species)) {
            'perro' => $words->female ? 'perra' : 'perro',
            'gato' => $words->female ? 'gata' : 'gato',
            default => 'mascota',
        };
    }

    private function hashtags(LostPet|FoundPet|SeenPet $post, Pet $pet, PetPostKind $kind): string
    {
        $species = $this->vocabulary->species($pet->species);
        $event = match ($kind) {
            PetPostKind::Lost => 'perdido',
            PetPostKind::Found => 'encontrado',
            PetPostKind::Seen => 'avistado',
        };

        $tags = [
            $species === null ? null : $species.$event,
            $kind === PetPostKind::Found ? 'mascotasencontradas' : 'mascotasperdidas',
            $this->hashtagFrom($post->location->city),
            $this->hashtagFrom($post->location->state),
            'misionmascota',
        ];

        return implode(' ', array_map(
            fn (string $tag): string => '#'.$tag,
            array_values(array_unique(array_filter($tags)))
        ));
    }

    private function hashtagFrom(?string $place): ?string
    {
        $tag = Str::of((string) $place)->ascii()->lower()->replaceMatches('/[^a-z0-9]/', '')->toString();

        return $tag === '' ? null : $tag;
    }

    /**
     * @param  array<int, string>  $items
     */
    private function joinNatural(array $items): string
    {
        if (count($items) <= 1) {
            return implode('', $items);
        }

        $last = array_pop($items);

        return implode(', ', $items).' y '.$last;
    }
}
