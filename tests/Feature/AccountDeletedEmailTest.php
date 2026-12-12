<?php

namespace Tests\Feature;

use App\Mail\AccountDeletedEmail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(AccountDeletedEmail::class)]
class AccountDeletedEmailTest extends TestCase
{
    public function test_footer_shows_the_instance_name_and_host(): void
    {
        config()->set('app.name', 'Rescate Patitas');
        config()->set('biz.site_host', 'patitas.example.org');

        $html = (new AccountDeletedEmail(
            recipientEmail: 'baja@example.com',
            recipientName: 'Ana',
            reason: 'Ya no lo necesito',
            outcome: 'Se eliminaron tus publicaciones',
        ))->render();

        $this->assertStringContainsString('Rescate Patitas', $html);
        $this->assertStringContainsString('patitas.example.org', $html);
        $this->assertStringNotContainsString('misionmascota.com.ar', $html);
    }
}
