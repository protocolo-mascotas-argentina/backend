<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

/**
 * Classifies an Instagram post scraped from a pet-rescue account into a post
 * type (lost / found / seen / not a pet post) and extracts the pet's physical
 * and contextual attributes from the caption and comments, so an internal
 * post + Pet record can be built for the matching engine.
 */
class InstagramPostClassifierAgent implements Agent, HasStructuredOutput
{
    public function __construct(private string $systemPrompt)
    {
        //
    }

    use Promptable;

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
            'is_pet_post' => $schema->boolean()
                ->description('true si el posteo trata sobre una mascota perdida, encontrada o avistada; false si es contenido no relacionado (promociones, avisos generales, etc.).')
                ->required(),
            'post_type' => $schema->string()
                ->description('Tipo de posteo. Uno de: LOST (mascota perdida/extraviada, se busca), FOUND (mascota encontrada y en resguardo), SEEN (avistamiento sin retención), UNKNOWN.')
                ->required(),
            'species' => $schema->string()
                ->description('Especie. Uno de: DOG, CAT, UNKNOWN.')
                ->required(),
            'gender' => $schema->string()
                ->description('Sexo. Uno de: MALE, FEMALE, UNKNOWN.')
                ->required(),
            'pet_name' => $schema->string()
                ->description('Nombre de la mascota si se menciona, de lo contrario cadena vacía.'),
            'breed' => $schema->string()
                ->description('Raza o mestizaje si se menciona o es evidente, de lo contrario cadena vacía.'),
            'size' => $schema->string()
                ->description('Tamaño. Uno de: SMALL, MEDIUM, LARGE, UNKNOWN.')
                ->required(),
            'colors' => $schema->array()
                ->items($schema->string()->description('Un color del pelaje en español (ej: negro, blanco, marrón).'))
                ->description('Colores del pelaje mencionados o evidentes.'),
            'location_state' => $schema->string()
                ->description('Provincia argentina si se menciona, de lo contrario cadena vacía.'),
            'location_city' => $schema->string()
                ->description('Ciudad o localidad si se menciona, de lo contrario cadena vacía.'),
            'location_zone' => $schema->string()
                ->description('Barrio o zona si se menciona, de lo contrario cadena vacía.'),
            'event_date' => $schema->string()
                ->description('Fecha del hecho (perdido/encontrado/avistado) en formato YYYY-MM-DD si es deducible, de lo contrario cadena vacía.'),
            'contact_phone' => $schema->string()
                ->description('Número de teléfono o celular de contacto si aparece en el texto o los comentarios, de lo contrario cadena vacía. Devolvé solo los dígitos tal como figuran (podés incluir el prefijo internacional con +), sin espacios, guiones ni paréntesis.'),
            'contact_instagram' => $schema->string()
                ->description('Usuario de Instagram de contacto (@usuario) al que hay que escribir para dar con la mascota si se menciona en el texto o los comentarios, de lo contrario cadena vacía. Devolvé solo el nombre de usuario sin la arroba.'),
            'description' => $schema->string()
                ->description('Descripción clara y concisa en español rioplatense, una sola línea, máximo 200 caracteres, con los datos útiles del posteo. NO incluyas datos de contacto (teléfonos, celulares, emails, @usuarios ni enlaces): esos van en sus campos correspondientes.')
                ->required(),
            'confidence' => $schema->integer()
                ->min(0)
                ->max(10)
                ->description('Confianza de la clasificación del 0 al 10.')
                ->required(),
        ];
    }

    public function provider(): string
    {
        return (string) config('biz.external_import.ai_provider', 'openai');
    }

    public function model(): string
    {
        return (string) config('biz.external_import.ai_model', 'gpt-5');
    }

    public function timeout(): int
    {
        return (int) config('biz.external_import.ai_timeout', 90);
    }
}
