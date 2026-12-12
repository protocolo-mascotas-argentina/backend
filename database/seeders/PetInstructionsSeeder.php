<?php

namespace Database\Seeders;

use App\Models\PetInstructionSet;
use App\Utils\Enums\PostType;
use App\Utils\Enums\Species;
use Illuminate\Database\Seeder;

/**
 * The copy for the read-and-accept step of each posting form.
 *
 * Re-running converges the database back to what is written here: the set is
 * matched on post type and species, and its cards are matched on position, so
 * a second run neither duplicates anything nor leaves stale cards behind. That
 * also means this file wins over edits made in the admin — bump the copy here
 * when a change should survive the next deploy.
 *
 * What the seeder never touches on a set that already exists: `revision` and
 * `enabled`. Those are the operator's, and resetting them would silently ask
 * every family to read the deck again, or switch a step back on.
 */
class PetInstructionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->sets() as $definition) {
            $set = PetInstructionSet::firstOrNew([
                'post_type' => $definition['post_type']->value,
                'species' => $definition['species']->value,
            ]);

            if (! $set->exists) {
                $set->revision = 1;
                $set->enabled = true;
            }

            $set->fill([
                'headline' => $definition['headline'],
                'subheadline' => $definition['subheadline'],
                'acceptance_label' => $definition['acceptance_label'],
            ])->save();

            $this->syncItems($set, $definition['items']);
        }
    }

    /**
     * Cards are keyed by their position in the deck, and anything the deck no
     * longer holds — a card that was dropped, a duplicate left by an earlier
     * run — is removed.
     *
     * @param  array<int, array{0: string, 1: string, 2: string}>  $items
     */
    private function syncItems(PetInstructionSet $set, array $items): void
    {
        $kept = [];

        foreach ($items as $index => $item) {
            $card = $set->items()->updateOrCreate([
                'position' => $index + 1,
            ], [
                'icon' => $item[0],
                'title' => $item[1],
                'body' => $item[2],
                'enabled' => true,
            ]);

            $kept[] = $card->id;
        }

        $set->items()->whereNotIn('id', $kept ?: [0])->delete();
    }

    /**
     * Lost and found forms each read their own golden rules; dogs and cats
     * share them.
     *
     * @return array<int, array<string, mixed>>
     */
    private function sets(): array
    {
        $combinations = [
            [PostType::LOST, Species::DOG],
            [PostType::LOST, Species::CAT],
            [PostType::FOUND, Species::DOG],
            [PostType::FOUND, Species::CAT],
        ];

        return array_map(fn (array $combination): array => [
            'post_type' => $combination[0],
            'species' => $combination[1],
            'headline' => 'Reglas de oro para publicar',
            'subheadline' => null,
            'acceptance_label' => 'Leí las reglas y me comprometo a seguirlas.',
            'items' => $combination[0] === PostType::LOST ? $this->lostRules() : $this->foundRules(),
        ], $combinations);
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function lostRules(): array
    {
        return [
            ['calendar', 'Pensalo como un caso, no como un posteo', 'Tu publicación no se pierde en un muro: dura lo que dure tu voluntad de estar en contacto con nosotros a través de ella.'],
            ['hashtag', 'Guardá tu número de caso', 'Al crear tu caso te vamos a dar tu MMN: es lo que identifica a tu mascota y su búsqueda en todo el país. Es permanente y está hecho para difundirse: sumalo cada vez que compartas el caso.'],
            ['shield', 'Cuidá tus datos y mantenelos al día', 'Tu contacto queda protegido para evitar estafas. Actualizá los datos cada vez que cambie algo.'],
            ['mail', 'Mantené el contacto', 'Respondé nuestros mensajes cuando haga falta y mirá tus emails: son el único medio para avisarte de avistamientos urgentes. Si un correo te parece sospechoso, consultanos por nuestro WhatsApp de soporte. Si perdemos contacto con vos, la publicación podría darse de baja por falta de respuesta.'],
            ['paw', 'Publicá una sola vez', 'Una publicación por persona y una sola mascota por publicación.'],
            ['camera', 'Subí fotos claras', 'Recientes, de distintos ángulos, con buena luz y buena calidad. Si tenía accesorios, sumá fotos con ellos.'],
            ['users', 'Contá con nosotros', 'Un equipo de personas de carne y hueso y la comunidad de miembros van a seguir tu caso, todos poniendo algo de su tiempo para ayudarte.'],
            ['warning', 'Nunca te vamos a pedir nada a cambio', 'Si alguien te pide plata o códigos a cambio de tu mascota, no pagues y avisanos. Las contribuciones son voluntarias, mantienen el sitio funcionando y se hacen sólo desde el sitio: nunca te vamos a pasar datos de pago por mensaje.'],
            ['chat', 'Ante la duda, escribinos', 'Por nuestro único WhatsApp oficial o a través de este sitio.'],
            ['map', 'Priorizá los avistamientos', 'Una mascota avistada puede alejarse rápido del lugar. Si pensás ir, pedí ayuda y tomá recaudos.'],
            ['heart', 'Mantené la fe', 'Puede tardar varios días en aparecer, y hay mascotas recuperadas después de años. Mantené tu fe viva tanto como puedas: estás en compañía.'],
            ['search', 'Usá las herramientas a tu favor', 'Te damos herramientas concretas para la búsqueda: un comparador que cruza tu caso con los tránsitos y avistamientos que nos comparte la comunidad. Está en vos usarlas: revisá los resultados seguido y marcá las similitudes que no son, así sabemos que ya las revisaste.'],
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function foundRules(): array
    {
        return [
            ['calendar', 'Pensalo como un caso, no como un posteo', 'Tu publicación no se pierde en un muro: dura lo que dure tu voluntad de estar en contacto con nosotros a través de ella.'],
            ['hashtag', 'Guardá tu número de caso', 'Al crear tu caso te vamos a dar tu MMN: es lo que identifica a la mascota y su búsqueda en todo el país. Es permanente y está hecho para difundirse: sumalo cada vez que compartas el caso.'],
            ['shield', 'Cuidá tus datos y mantenelos al día', 'Tu contacto queda protegido. Actualizá los datos cada vez que cambie algo.'],
            ['mail', 'Mantené el contacto', 'Respondé nuestros mensajes cuando haga falta y mirá tus emails: son el único medio para avisarte de posibilidades de reencuentro. Si un correo te parece sospechoso, consultanos por nuestro WhatsApp de soporte. Si perdemos contacto con vos, la publicación podría darse de baja por falta de respuesta.'],
            ['paw', 'Publicá una sola vez', 'Una publicación por persona y una sola mascota por publicación.'],
            ['camera', 'Subí fotos tal cual la encontraste', 'Claras, recientes, de distintos ángulos, con buena luz y buena calidad. Si tenía accesorios al encontrarla, sumá fotos con ellos, y no le cambies el aspecto.'],
            ['users', 'Contá con nosotros', 'Un equipo de personas de carne y hueso y la comunidad de miembros van a seguir tu caso, todos poniendo algo de su tiempo para ayudarte.'],
            ['warning', 'Nunca te vamos a pedir nada a cambio', 'No cobres por devolverla, y si alguien te pide plata o códigos, no pagues y avisanos. Las contribuciones son voluntarias, mantienen el sitio funcionando y se hacen sólo desde el sitio: nunca te vamos a pasar datos de pago por mensaje.'],
            ['chat', 'Ante la duda, escribinos', 'Por nuestro único WhatsApp oficial o a través de este sitio.'],
            ['map', 'Contanos si la trasladaste', 'Una mascota puede alejarse rápido del lugar donde se extravió. Si la trasladaste en vehículo, mencionalo en el caso.'],
            ['heart', 'Dale tiempo a su familia', 'Puede tardar varios días en publicar o aparecer. Dale un tiempo prudente, al menos de 7 a 15 días, para darle la oportunidad de reencuentro.'],
            ['search', 'Usá las herramientas a tu favor', 'Te damos herramientas concretas para la búsqueda: un comparador que cruza el caso con las mascotas perdidas que publican las familias. Está en vos usarlas: revisá los resultados seguido y marcá las similitudes que no son, así sabemos que ya las revisaste.'],
        ];
    }
}
