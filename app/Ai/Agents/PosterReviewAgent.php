<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class PosterReviewAgent implements Agent, HasStructuredOutput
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
            'improved_description' => $schema->string()
                ->description('Descripción reescrita: clara, ordenada y concisa, en español rioplatense, una sola línea, máximo 180 caracteres.')
                ->required(),
            'score' => $schema->integer()
                ->min(0)
                ->max(10)
                ->description('Puntaje de calidad del 0 al 10 según cuántos datos útiles (no visibles en una foto) y qué tan clara es la descripción.')
                ->required(),
            'feedback' => $schema->array()
                ->items($schema->string()->description('Una sugerencia breve.'))
                ->min(1)
                ->max(5)
                ->description('Lista de sugerencias breves y accionables para mejorar la descripción.')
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
