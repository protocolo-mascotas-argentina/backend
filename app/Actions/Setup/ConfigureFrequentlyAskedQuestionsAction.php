<?php

namespace App\Actions\Setup;

use App\Models\FrequentlyAskedQuestion;

/**
 * Sets or Updates the default Content for Q&A blocks that are displayed at the
 * header of the landing page.
 */
class ConfigureFrequentlyAskedQuestionsAction
{
    public function __invoke()
    {
        FrequentlyAskedQuestion::updateOrCreate([
            'question' => '¿Cómo funciona el sitio?',
        ], [
            'answer' => '
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">En nuestra plataforma, recolectamos publicaciones de mascotas que han sido perdidas o encontradas. Para optimizar el proceso de búsqueda, clasificamos detalladamente las características de cada animal, lo que nos permite automatizar y afinar la identificación de coincidencias. Cuando detectamos pistas prometedoras que podrían conducir a un feliz reencuentro, nos encargamos de alertar a las partes involucradas. Así, facilitamos la evaluación de la información y el seguimiento necesario para que mascotas y familias puedan volver a estar juntas. Nuestro sistema está diseñado para hacer este proceso tan eficiente y ágil como sea posible.</p>
            ',
            'position' => 1,
        ]);

        FrequentlyAskedQuestion::updateOrCreate([
            'question' => '¿Hay algún costo por publicar o buscar mascotas en el sitio?',
        ], [
            'answer' => '
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">No hay ningún costo asociado con la publicación de avisos de mascotas perdidas o encontradas en el sitio. Esto se hace con el fin de asegurar que todos tengan acceso a esta herramienta esencial sin barreras financieras. Para sostener los costos operativos de la plataforma, se recurre a donaciones y otros servicios o formas de financiamiento, sin afectar la gratuidad de las publicaciones para los usuarios que buscan reunirse con sus mascotas.</p>
            ',
            'position' => 2,
        ]);

        FrequentlyAskedQuestion::updateOrCreate([
            'question' => '¿Cuánto tiempo se mantiene publicado un aviso de mascota perdida/encontrada?',
        ], [
            'answer' => '
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">Los avisos de mascotas perdidas duran 15 días y deben renovarse (por 15 días más) manualmente. Renovar manualmente no tiene costo y puede hacerse las veces que sea necesario. Las encontradas y avistadas se mantienen activos indefinidamente, siempre que proporcionen información útil para la búsqueda. La plataforma utiliza un motor de búsqueda automático diseñado para maximizar las posibilidades de reencuentro, sin importar cuánto tiempo haya pasado desde la publicación.</p>
            ',
            'position' => 3,
        ]);

        FrequentlyAskedQuestion::updateOrCreate([
            'question' => '¿Qué territorio abarcan las publicaciones?',
        ], [
            'answer' => '
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">El territorio que abarca es toda la República Argentina, brindando un alcance nacional para la publicación y búsqueda de mascotas perdidas o encontradas.</p>
            ',
            'position' => 4,
        ]);

        FrequentlyAskedQuestion::updateOrCreate([
            'question' => '¿Hacen búsquedas físicas y/o rescate?',
        ], [
            'answer' => '
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">Actualmente, no realizamos búsquedas físicas ni rescates. Nuestra función se centra en proporcionar una plataforma digital para organizar la información y automatizar la búsqueda y coincidencia de mascotas perdidas o encontradas.</p>
            ',
            'position' => 5,
        ]);

        FrequentlyAskedQuestion::updateOrCreate([
            'question' => '¿Qué debo hacer si encuentro una mascota?',
        ], [
            'answer' => '
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">Si te encontrás con una mascota, es clave actuar con responsabilidad:</p>
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">Publicá ya mismo: Ingresá en plataformas como Misión Mascota para subir la data de la mascota que encontraste, ayudando así a que vuelva con su familia.</p>
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">Dejá tus datos claros: Pasá un contacto donde seguro te puedan ubicar si hay coincidencia.</p>
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">Si la situación cambia, actualizá la info: Si la mascota se va con otra familia o cambiás su lugar de tránsito, no te olvides de compartir los contactos nuevos.</p>
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">Actuando así, te asegurás de estar haciendo lo posible para que la mascota regrese con su familia o encuentre un nuevo hogar seguro.</p>
            ',
            'position' => 6,
        ]);

        FrequentlyAskedQuestion::updateOrCreate([
            'question' => '¿Ustedes difunden las publicaciones?',
        ], [
            'answer' => '
                <p class="px-5 py-1 bg-white text-gray-700 leading-loose">No realizamos la difusión directa de publicaciones. Nuestra labor consiste en recibir y organizar los datos de las mascotas perdidas para activar nuestro motor de búsqueda automático, optimizando los procesos de búsqueda para reducir tiempos cruciales para el bienestar de los animales perdidos.</p>
            ',
            'position' => 7,
        ]);
    }
}
