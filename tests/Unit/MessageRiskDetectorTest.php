<?php

namespace Tests\Unit;

use App\Models\Message;
use App\Services\Inbox\MessageRiskDetector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(MessageRiskDetector::class)]
class MessageRiskDetectorTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: array<int, string>}>
     */
    public static function bodies(): array
    {
        return [
            'plain sighting' => ['La vi en la plaza a las 10, tenía collar rojo.', []],
            'alias' => ['Pasame la plata al alias perro.feliz', [Message::FLAG_PAYMENT]],
            'reward' => ['Te la devuelvo si me das la recompensa', [Message::FLAG_PAYMENT]],
            'transfer' => ['Hacé una transferencia y te la llevo', [Message::FLAG_PAYMENT]],
            'cbu digits' => ['0000003100000000000000', [Message::FLAG_PAYMENT]],
            'payment' => ['Mandame el pago', [Message::FLAG_PAYMENT]],
            'link' => ['Mirá esto https://example.com/foto', [Message::FLAG_LINK]],
            'bare domain' => ['Entrá a encontratumascota.com', [Message::FLAG_LINK]],
            'phone number is fine' => ['Llamame al 11 5566 7788', []],
        ];
    }

    #[DataProvider('bodies')]
    public function test_flags(string $body, array $expected): void
    {
        $this->assertSame($expected, (new MessageRiskDetector)->flagsFor($body));
    }
}
