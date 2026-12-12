@extends('layouts.landing')

@section('title', 'Programa Piloto de Recompensas por Reencuentro')

@section('content')

    @include('landing.header')

<div class="bg-white rounded mt-0 p-8 mx-auto max-w-3xl">
    <section class="mb-6">
        <h2 class="text-xl font-semibold mb-2">1. Descripción del Programa</h2>
        <p class="text-gray-700">El Programa Piloto tiene como objetivo incentivar y recompensar a las personas que colaboran en el reencuentro de mascotas perdidas con sus familias (en adelante, "el Transitante"). Este programa estará vigente hasta el <strong>1 de marzo de 2025</strong>.</p>
    </section>

    <section class="mb-6">
        <h2 class="text-xl font-semibold mb-2">2. Participación en el Programa</h2>
        <ul class="list-disc list-inside text-gray-700">
            <li><strong>Optatividad de la Recompensa:</strong> El Transitante puede decidir si desea o no recibir la recompensa ofrecida por el Programa. Esta decisión debe ser comunicada al momento de ingresar el reporte de mascota encontrada.</li>
            <li><strong>Publicación Obligatoria:</strong> Tanto la publicación de la mascota perdida como la publicación de la mascota encontrada deben realizarse a través de la plataforma Misión Mascota. La efectividad del Programa depende de que el sistema de coincidencias de la plataforma detecte un emparejamiento entre ambas publicaciones.</li>
        </ul>
    </section>

    <section class="mb-6">
        <h2 class="text-xl font-semibold mb-2">3. Condiciones de la Recompensa</h2>
        <ul class="list-disc list-inside text-gray-700">
            <li><strong>Reencuentro Confirmado:</strong> La recompensa se hará efectiva únicamente cuando se haya concretado el reencuentro entre la mascota y su familia, asegurando que la mascota esté sana y salva.</li>
            <li><strong>Verificación de Identidad:</strong> Para realizar el pago, será necesario realizar una verificación de identidad del beneficiario.</li>
            <li><strong>Tope Máximo:</strong> El monto máximo de la recompensa será de hasta $30.000 (treinta mil pesos argentinos).</li>
            <li><strong>Fuente de los Fondos:</strong> La recompensa puede ser otorgada:
                <ul class="list-disc list-inside ml-4">
                    <li>Por la plataforma Misión Mascota.</li>
                    <li>En modalidad de co-pago entre la plataforma y la familia beneficiada por el reencuentro.</li>
                </ul>
            </li>
            <li><strong>Forma de Pago:</strong> La recompensa se entregará en efectivo o mediante transferencia bancaria, según el criterio y la decisión exclusiva de la plataforma.</li>
        </ul>
    </section>

    <section class="mb-6">
        <h2 class="text-xl font-semibold mb-2">4. Exclusiones y Limitaciones</h2>
        <ul class="list-disc list-inside text-gray-700">
            <li><strong>Casos No Elegibles:</strong>
                <ul class="list-disc list-inside ml-4">
                    <li>Mascotas encontradas y reencontradas sin haber sido publicadas en la plataforma.</li>
                    <li>Coincidencias detectadas fuera del sistema de Misión Mascota.</li>
                </ul>
            </li>
            <li><strong>Decisiones de la Plataforma:</strong> Misión Mascota se reserva el derecho de verificar la información brindada y determinar la elegibilidad del Transitante y de la familia para acceder a la recompensa.</li>
            <li><strong>Fraude o Abuso:</strong> Cualquier intento de fraude, abuso o manipulación del sistema podrá resultar en la descalificación del Programa y la posible suspensión de la cuenta involucrada en la plataforma.</li>
        </ul>
    </section>

    <section class="mb-6">
        <h2 class="text-xl font-semibold mb-2">5. Responsabilidades</h2>
        <ul class="list-disc list-inside text-gray-700">
            <li><strong>De la Plataforma:</strong> Misión Mascota no garantiza la efectividad del reencuentro, ni la disponibilidad de la recompensa en todos los casos. La participación en el Programa implica la aceptación de estas limitaciones.</li>
            <li><strong>Del Transitante:</strong> El Transitante es responsable de proporcionar información precisa y completa sobre la mascota encontrada y colaborar en el proceso de reencuentro.</li>
            <li><strong>De la Familia Beneficiada:</strong> En los casos de co-pago, la familia beneficiada debe cumplir con los términos acordados para efectivizar la recompensa.</li>
        </ul>
    </section>

    <section class="mb-6">
        <h2 class="text-xl font-semibold mb-2">6. Modificaciones y Terminación del Programa</h2>
        <p class="text-gray-700">Misión Mascota se reserva el derecho de modificar, suspender o terminar el Programa en cualquier momento y sin previo aviso. Las modificaciones se aplicarán a todos los participantes, incluidos aquellos en proceso de reclamo de una recompensa.</p>
    </section>

    <section class="mb-6">
        <h2 class="text-xl font-semibold mb-2">7. Aceptación de los Términos</h2>
        <p class="text-gray-700">La participación en el Programa implica la aceptación plena de estos términos y condiciones. Para consultas adicionales, puede comunicarse con nuestro equipo de soporte a través de <a href="mailto:{{ config('biz.contact_email') }}" class="text-blue-500 underline">{{ config('biz.contact_email') }}</a>.</p>
    </section>

    <p class="text-center text-gray-500">Gracias por formar parte de Misión Mascota y por ayudar a construir una comunidad más solidaria.</p>
</div>

@endsection
