<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

#[CoversNothing]
class PhotoGuidelinesPageTest extends TestCase
{
    public function test_the_guide_states_the_mandatory_photo_requirements(): void
    {
        $response = $this->get(route('help.photo-guidelines'));

        $response->assertOk();
        $response->assertSee('Requisitos obligatorios');
        $response->assertSee('Mínimo 1 foto y máximo '.config('biz.form_photos.max'), false);
        $response->assertSee('<strong>al menos 5</strong>', false);
        $response->assertSee('hasta '.config('biz.form_photos.max_size_mb').'MB cada archivo.', false);
    }
}
