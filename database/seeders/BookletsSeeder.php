<?php

namespace Database\Seeders;

use App\Models\Booklet;
use App\Utils\Enums\BookletMode;
use Illuminate\Database\Seeder;

class BookletsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Booklet::truncate();
        Booklet::updateOrCreate([
            'filename' => 'como-hacer-un-aviso-en-papel-de-mascota-perdida',
        ], [
            'name' => 'Cómo hacer un aviso en papel de mascota perdida',
            'excerpt' => 'El tiempo es crucial. Esta guía rápida te ayuda a hacer un aviso en papel para tu mascota perdida, asegurando que incluya todos los detalles esenciales para ser efectivo.',
            'price' => 0,
            'mode' => BookletMode::GENERAL_PUBLIC->value,
            'position' => 1,
            'category' => 'consejos',
            'edition' => '2024-06-06',
        ]);

        Booklet::updateOrCreate([
            'filename' => 'como-prevenir-el-robo-de-mi-mascota',
        ], [
            'name' => 'Cómo prevenir el robo de mi mascota',
            'excerpt' => 'El robo de mascotas es un problema creciente que afecta a muchos dueños de perros y gatos. Esta guía rápida te proporciona pasos y consejos prácticos para reducir el riesgo de que tu mascota sea robada, incluyendo la identificación segura, la vigilancia constante, la seguridad del entorno, el entrenamiento adecuado, y la comunicación con redes de vecinos y plataformas especializadas.',
            'price' => 0,
            'mode' => BookletMode::MEMBERS_ONLY->value,
            'position' => 2,
            'category' => 'consejos',
            'edition' => '2024-06-25',
        ]);
    }
}
