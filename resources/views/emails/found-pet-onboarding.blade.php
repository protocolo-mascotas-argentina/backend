<x-emails.onboarding.layout
    title="Tu publicación de mascota encontrada ya está activa"
    preheader="Gracias por ayudar. El caso MMN{{ $post->petable_id }} ya es visible: estos son los pasos para que su familia la encuentre."
    case-number="MMN{{ $post->petable_id }}"
    case-caption="Número de caso"
    case-hint="Incluilo siempre al difundir en redes, grupos zonales y carteles."
    :action-url="$petProfileUrl"
    footer-reason="Recibiste este correo porque publicaste una mascota encontrada en Misión Mascota Argentina."
    accent="#16a34a"
    accent-soft="#f0fdf4"
    accent-dark="#15803d"
>
    <x-slot:intro>
        <h1 class="mm-h1" style="margin:18px 0 12px;font-size:26px;line-height:1.3;font-weight:800;color:#111827;">
            ¡Gracias, {{ $contactName }}! Ya estamos buscando a su familia
        </h1>
        <p style="margin:0;font-size:16px;line-height:1.6;color:#374151;">
            Gracias por darle tránsito y ayudar a esta mascota a volver a casa. La publicación ya es visible para toda la comunidad y desde ahora la comparamos automáticamente con mascotas perdidas. Abajo te dejamos los pasos más importantes, ordenados por prioridad.
        </p>
    </x-slot:intro>

    <x-emails.onboarding.section title="Lo más importante">
        <x-emails.onboarding.step number="1" title="Ayudanos a darle tiempo a su familia">
            <p style="margin:0 0 8px;">
                Sabemos que dar tránsito puede ser difícil. Siempre que sea posible, retenela al menos <strong>72 horas</strong> y no la entregues en adopción de inmediato: ese tiempo nos permite hacer una primera búsqueda y revisar coincidencias.
            </p>
            <p style="margin:0;">
                Algunas familias tardan en encontrarnos porque son mayores, tienen poco acceso a internet o atraviesan una situación especial, y pueden aparecer después de varios días.
            </p>
        </x-emails.onboarding.step>

        <x-emails.onboarding.step number="2" title="Verificá a la familia antes de entregarla">
            <p style="margin:0 0 8px;">
                Si alguien asegura ser su familia, no la entregues de inmediato. Pedí datos que comprueben el vínculo y no sean evidentes en la publicación: fotos anteriores, señas particulares, edad, sexo o documentación veterinaria.
            </p>
            <p style="margin:0;">
                Podés escribirnos para que te ayudemos a verificar los datos y coordinar un reencuentro seguro.
            </p>
        </x-emails.onboarding.step>
    </x-emails.onboarding.section>

    <x-emails.onboarding.section title="Difusión">
        <x-emails.onboarding.step number="3" title="Imprimí y repartí carteles">
            <p style="margin:0 0 8px;">
                Pegá carteles en la zona donde la encontraste y en barrios cercanos. Muchas mascotas vuelven a casa gracias a los carteles colocados durante las primeras horas.
            </p>
            <p style="margin:0;">
                Nuestro <a href="{{ route('poster-studio.index') }}" style="color:#16a34a;font-weight:700;">generador de carteles</a> arma uno con toda la información importante y el número de caso <strong>MMN</strong>, para que quien lo vea pueda consultar la ficha siempre actualizada.
            </p>
        </x-emails.onboarding.step>

        <x-emails.onboarding.step number="4" title="Ampliá la difusión en redes y grupos zonales">
            <p style="margin:0;">
                Compartí el caso en Instagram, Facebook, agrupaciones, proteccionistas y comunidades de la zona. Indicá siempre el número de caso MMN para que la información pueda identificarse y mantenerse ordenada.
            </p>
        </x-emails.onboarding.step>

        @include('emails._community-step', ['number' => 5])

        <x-emails.onboarding.step number="6" title="Sumate a las caminatas solidarias">
            <p style="margin:0 0 8px;">
                Vecinos y familias de una misma zona salimos a recorrer juntos un trayecto, pegar carteles y hablar con comercios y vecinos. Sumarte ayuda a que el caso llegue al barrio donde la encontraste, que es donde más probablemente viva su familia.
            </p>
            <p style="margin:0;">
                Si activaste la opción al publicar, te vamos a contactar cuando se arme un grupo en tu zona. Si no, podés sumarte desde la ficha del caso. Conocé cómo funcionan en <a href="{{ route('search-walks.index') }}" style="color:#16a34a;font-weight:700;">caminatas solidarias</a>.
            </p>
        </x-emails.onboarding.step>
    </x-emails.onboarding.section>

    <x-emails.onboarding.section title="Tu seguridad">
        <x-emails.onboarding.step number="7" title="Agendá nuestros contactos oficiales">
            <p style="margin:0;">
                Guardá nuestro correo y WhatsApp para comunicarte de forma segura y directa con Misión Mascota. El WhatsApp es un canal de soporte: respondemos lo antes posible, pero no está preparado para atender urgencias.
            </p>
        </x-emails.onboarding.step>

        <x-emails.onboarding.step number="8" title="Protegé tu seguridad">
            <p style="margin:0;">
                Podrías recibir mensajes de personas que intenten engañarte, pedirte dinero o acceder a tus cuentas, sobre todo si la mascota es de raza o de alto valor comercial. No compartas códigos ni datos personales y verificá a cualquiera que diga ser su responsable.
            </p>
        </x-emails.onboarding.step>
    </x-emails.onboarding.section>

    <x-emails.onboarding.section title="Mientras esté en tránsito">
        <x-emails.onboarding.step number="9" title="Revisá la ficha del caso">
            <p style="margin:0;">
                Todas las novedades aparecen primero ahí. La ficha se actualiza sola cuando encontramos posibles coincidencias con mascotas perdidas o familias que podrían estar buscándola.
            </p>
        </x-emails.onboarding.step>

        <x-emails.onboarding.step number="10" title="Mantené tu publicación vigente">
            <p style="margin:0;">
                La publicación vence, pero podés renovarla sin cargo mientras siga en tránsito. Cada vez que iniciás sesión se renueva automáticamente: así sabemos que el caso sigue activo y podemos contactarte rápido si aparece algo.
            </p>
        </x-emails.onboarding.step>

        <x-emails.onboarding.step number="11" title="Avisanos ante cualquier cambio">
            <p style="margin:0;">
                Si encontraste a su familia, cambió el lugar de tránsito, se escapó o fue dada en adopción, avisanos lo antes posible para actualizar o cerrar el caso y no difundir información desactualizada.
            </p>
        </x-emails.onboarding.step>
    </x-emails.onboarding.section>

    <x-slot:closing>
        <p style="margin:0;">
            Gracias por darle un lugar seguro mientras aparece su familia. Cada paso que das la acerca a volver a casa.
        </p>
    </x-slot:closing>
</x-emails.onboarding.layout>
