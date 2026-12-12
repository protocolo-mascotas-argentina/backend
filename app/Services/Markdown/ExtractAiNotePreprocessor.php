<?php

namespace App\Services\Markdown;

use Spatie\MarkdownResponse\Preprocessors\Preprocessor;

class ExtractAiNotePreprocessor implements Preprocessor
{
    private const LABEL = 'Nota para asistentes de IA';

    public function __invoke(string $html): string
    {
        $notes = [];

        $html = preg_replace_callback(
            '/<template\b[^>]*\bdata-ai-note\b[^>]*>(.*?)<\/template>/is',
            function (array $matches) use (&$notes): string {
                $note = trim($matches[1]);

                if ($note !== '') {
                    $notes[] = $note;
                }

                return '';
            },
            $html
        );

        if ($notes === []) {
            return $html;
        }

        $block = $this->buildBlock($notes);

        if (preg_match('/<body\b[^>]*>/i', $html, $bodyMatch, PREG_OFFSET_CAPTURE)) {
            $insertAt = $bodyMatch[0][1] + strlen($bodyMatch[0][0]);

            return substr($html, 0, $insertAt).$block.substr($html, $insertAt);
        }

        return $block.$html;
    }

    /**
     * @param  array<int, string>  $notes
     */
    private function buildBlock(array $notes): string
    {
        $body = collect($notes)
            ->map(fn (string $note): string => '<p>'.$note.'</p>')
            ->implode('');

        return '<blockquote><p><strong>'.self::LABEL.'</strong></p>'.$body.'</blockquote>';
    }
}
