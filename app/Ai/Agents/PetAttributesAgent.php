<?php

namespace App\Ai\Agents;

use App\Actions\CompletePetAttributes;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

/**
 * Reads a pet case's photos (and its written description as a fallback) and
 * estimates the physical traits the matching engine needs: porte, largo de
 * pelaje and coat colours.
 *
 * Every field carries its own 0-10 confidence so the caller can drop weak
 * guesses instead of poisoning the comparison scores; see
 * {@see CompletePetAttributes}.
 */
class PetAttributesAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * The quick post form waits for the answer while the family looks at a
     * spinner, so it asks for a shorter timeout than the queued job does.
     */
    public function __construct(private string $systemPrompt, private ?int $timeoutSeconds = null) {}

    public function instructions(): string
    {
        return $this->systemPrompt;
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'size' => $schema->integer()
                ->min(0)
                ->max(5)
                ->description('Porte de la mascota adulta: 1 Mini/Toy, 2 Pequeño, 3 Mediano, 4 Grande, 5 Gigante. Devolvé 0 si no lo podés estimar.')
                ->required(),
            'size_confidence' => $schema->integer()
                ->min(0)
                ->max(10)
                ->description('Confianza del 0 al 10 en el porte estimado.')
                ->required(),
            'coat_length' => $schema->integer()
                ->min(-1)
                ->max(3)
                ->description('Largo del pelaje: 0 sin pelo, 1 pelo corto, 2 pelo medio, 3 pelo largo. Devolvé -1 si no lo podés estimar.')
                ->required(),
            'coat_length_confidence' => $schema->integer()
                ->min(0)
                ->max(10)
                ->description('Confianza del 0 al 10 en el largo de pelaje estimado.')
                ->required(),
            'coat_colors' => $schema->array()
                ->items($schema->string()->description('Un color de la paleta permitida, en formato hexadecimal #RRGGBB.'))
                ->max(3)
                ->description('Colores del pelaje ordenados de mayor a menor superficie del animal, entre 1 y 3. Usá SOLO códigos de la paleta permitida. Array vacío si no los podés estimar.')
                ->required(),
            'coat_colors_confidence' => $schema->integer()
                ->min(0)
                ->max(10)
                ->description('Confianza del 0 al 10 en los colores de pelaje estimados.')
                ->required(),
            'photo_subject' => $schema->string()
                ->enum(['dog', 'cat', 'other_animal', 'person', 'flyer', 'none'])
                ->description('Qué muestran las fotos: dog (un perro), cat (un gato), other_animal, person, flyer (un afiche, captura de pantalla o texto) o none (no se ve nada claro). Si no hay fotos, none.'),
            'notes' => $schema->string()
                ->description('Observación breve en español sobre en qué te basaste o por qué algún campo quedó sin estimar. Máximo 200 caracteres.'),
        ];
    }

    public function provider(): string
    {
        return (string) config('biz.pet_attributes.ai_provider', 'openai');
    }

    public function model(): string
    {
        return (string) config('biz.pet_attributes.ai_model', 'gpt-5');
    }

    public function timeout(): int
    {
        return $this->timeoutSeconds ?? (int) config('biz.pet_attributes.ai_timeout', 90);
    }
}
