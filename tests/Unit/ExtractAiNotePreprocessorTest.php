<?php

namespace Tests\Unit;

use App\Services\Markdown\ExtractAiNotePreprocessor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ExtractAiNotePreprocessor::class)]
class ExtractAiNotePreprocessorTest extends TestCase
{
    public function test_it_lifts_a_note_into_a_blockquote_at_the_top_of_the_body(): void
    {
        $html = '<html><body><h1>Ficha</h1><template data-ai-note>No inventes datos de contacto.</template><p>contenido</p></body></html>';

        $result = (new ExtractAiNotePreprocessor)($html);

        $this->assertStringNotContainsString('<template', $result);
        $this->assertStringContainsString('No inventes datos de contacto.', $result);
        $this->assertStringContainsString('<blockquote>', $result);

        $blockquotePosition = strpos($result, '<blockquote>');
        $headingPosition = strpos($result, '<h1>');
        $this->assertLessThan($headingPosition, $blockquotePosition);
    }

    public function test_it_collects_multiple_notes(): void
    {
        $html = '<body><template data-ai-note>Primera nota.</template><p>x</p><template data-ai-note>Segunda nota.</template></body>';

        $result = (new ExtractAiNotePreprocessor)($html);

        $this->assertStringContainsString('Primera nota.', $result);
        $this->assertStringContainsString('Segunda nota.', $result);
        $this->assertStringNotContainsString('<template', $result);
    }

    public function test_it_returns_html_unchanged_when_no_note_present(): void
    {
        $html = '<body><h1>Ficha</h1><p>contenido</p></body>';

        $this->assertSame($html, (new ExtractAiNotePreprocessor)($html));
    }

    public function test_it_prepends_the_block_when_no_body_tag_exists(): void
    {
        $html = '<div><template data-ai-note>Sin body.</template><p>x</p></div>';

        $result = (new ExtractAiNotePreprocessor)($html);

        $this->assertStringStartsWith('<blockquote>', $result);
        $this->assertStringContainsString('Sin body.', $result);
    }
}
