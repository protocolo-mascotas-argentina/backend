<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

/**
 * Writes search-engine-friendly copy for a lost/found/seen pet post from its
 * structured characteristics, returning a short meta title, a meta description
 * and a longer on-page body split into predictable sections.
 */
class PostSeoWriterAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    public function __construct(private string $systemPrompt) {}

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
            'seo_title' => $schema->string()
                ->description('Título SEO en español rioplatense, claro y con la palabra clave principal (mascota, zona). Sin emojis. Máximo 60 caracteres.')
                ->required(),
            'seo_description' => $schema->string()
                ->description('Meta descripción para el snippet de Google. Una sola línea, atractiva y precisa, en español rioplatense. Máximo 155 caracteres.')
                ->required(),
            'seo_body' => $schema->string()
                ->description('Texto para la página con secciones fijas en este orden y con estos encabezados exactos: "Descripción", "Características distintivas", "Zona", "Fecha". Cada sección en un párrafo breve. Solo datos provistos, sin inventar. Español rioplatense, sin emojis, sin teléfonos ni enlaces.')
                ->required(),
        ];
    }

    public function provider(): string
    {
        return (string) config('biz.poster_studio.ai_provider', 'openai');
    }

    public function model(): string
    {
        return (string) config('biz.poster_studio.ai_model', 'gpt-5');
    }

    public function timeout(): int
    {
        return (int) config('biz.poster_studio.ai_timeout', 90);
    }
}
