<?php

namespace App\Services\Checkin;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\PostCheckinAnswer;

/**
 * The wording of the check-in. One question per post type, because "are you
 * still there?" means something different to a family that is searching, to a
 * transit home holding a pet, and to someone who reported a sighting.
 *
 * @phpstan-type CheckinOption array{value: string, answer: PostCheckinAnswer, label: string, hint: string}
 */
class CheckinQuestionnaire
{
    public function question(LostPet|FoundPet|SeenPet $post): string
    {
        $name = $this->petName($post);

        return match (true) {
            $post instanceof LostPet => "¿Seguís buscando a {$name}?",
            $post instanceof FoundPet => "¿{$name} sigue con vos?",
            default => "¿Tenés novedades del avistaje de {$name}?",
        };
    }

    public function intro(LostPet|FoundPet|SeenPet $post): string
    {
        return match (true) {
            $post instanceof LostPet => 'Queremos saber cómo sigue la búsqueda para mantener el aviso al día y no ocupar el lugar de otro caso si ya se resolvió.',
            $post instanceof FoundPet => 'Queremos saber si la seguís teniendo en tránsito, así el aviso refleja la situación real y podemos ayudarte si necesitás moverla.',
            default => 'Queremos saber si supiste algo más de esta mascota después de tu avistaje.',
        };
    }

    public function notePrompt(LostPet|FoundPet|SeenPet $post): string
    {
        return match (true) {
            $post instanceof LostPet => '¿Hubo alguna pista nueva? ¿Necesitás ayuda con algo puntual?',
            $post instanceof FoundPet => '¿Hasta cuándo podés tenerla? ¿Necesitás ayuda con el tránsito?',
            default => '¿Volviste a verla? ¿Sabés algo más?',
        };
    }

    /**
     * @return array<int, CheckinOption>
     */
    public function options(LostPet|FoundPet|SeenPet $post): array
    {
        $name = $this->petName($post);

        $options = match (true) {
            $post instanceof LostPet => [
                [PostCheckinAnswer::StillOpen, 'Sí, la seguimos buscando', 'Mantenemos el aviso activo y seguimos comparándola con las mascotas encontradas.'],
                [PostCheckinAnswer::Reunited, 'Ya apareció, está en casa', "Cerramos el aviso de {$name} como reencuentro."],
                [PostCheckinAnswer::Deceased, 'La encontramos sin vida', 'Cerramos el aviso y lo pasamos al memorial.'],
                [PostCheckinAnswer::Closed, 'Dejamos de buscar', 'Cerramos el aviso. Podés reabrirlo cuando quieras escribiéndonos.'],
            ],
            $post instanceof FoundPet => [
                [PostCheckinAnswer::StillOpen, 'Sí, sigue conmigo', 'Mantenemos el aviso activo para que su familia pueda encontrarla.'],
                [PostCheckinAnswer::Reunited, 'Ya la retiró su familia', "Cerramos el aviso de {$name} como reencuentro."],
                [PostCheckinAnswer::Adopted, 'Quedó en adopción', 'Cerramos el aviso como adopción.'],
                [PostCheckinAnswer::Closed, 'Ya no la tengo', 'Cerramos el aviso. Contanos abajo qué pasó, así sabemos cómo seguir.'],
            ],
            default => [
                [PostCheckinAnswer::StillOpen, 'Sin novedades', 'Dejamos el avistaje publicado por si alguien lo cruza con una búsqueda.'],
                [PostCheckinAnswer::Reunited, 'Sé que volvió con su familia', 'Cerramos el avistaje como reencuentro.'],
                [PostCheckinAnswer::Closed, 'Prefiero cerrar el aviso', 'Damos de baja el avistaje.'],
            ],
        };

        return array_map(fn (array $option): array => [
            'value' => $option[0]->value,
            'answer' => $option[0],
            'label' => $option[1],
            'hint' => $option[2],
        ], $options);
    }

    /**
     * The answers this post type accepts, for validation.
     *
     * @return array<int, string>
     */
    public function allowedValues(LostPet|FoundPet|SeenPet $post): array
    {
        return array_column($this->options($post), 'value');
    }

    public function petName(LostPet|FoundPet|SeenPet $post): string
    {
        $name = trim((string) ($post->pet_name ?? ''));

        return $name !== '' ? $name : 'la mascota';
    }
}
