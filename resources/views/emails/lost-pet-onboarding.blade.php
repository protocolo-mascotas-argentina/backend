<x-emails.onboarding.layout
    title="Tu publicación de mascota perdida ya está activa"
    preheader="Tu caso MMN{{ $post->petable_id }} ya es visible. Estos son los pasos que más ayudan en las primeras horas."
    case-number="MMN{{ $post->petable_id }}"
    case-caption="Número de caso · {{ $post->pet_name ?? 'tu mascota' }}"
    case-hint="Incluilo siempre al difundir en redes, grupos zonales y carteles."
    :action-url="$petProfileUrl"
    :community-walks="false"
    footer-reason="Recibiste este correo porque publicaste una mascota perdida en Misión Mascota Argentina."
>
    <x-slot:intro>
        <h1 class="mm-h1" style="margin:18px 0 12px;font-size:26px;line-height:1.3;font-weight:800;color:#111827;">
            Hola {{ $contactName }}, la búsqueda de {{ $post->pet_name ?? 'tu mascota' }} ya está en marcha
        </h1>
        <p style="margin:0;font-size:16px;line-height:1.6;color:#374151;">
            La ficha ya está publicada y es visible para toda la comunidad de Misión Mascota. Desde ahora la comparamos automáticamente con mascotas encontradas y avistadas. Abajo te dejamos los pasos que más ayudan, ordenados por prioridad.
        </p>
    </x-slot:intro>

    <x-emails.onboarding.section title="En las primeras horas">
        <x-emails.onboarding.step number="1" title="Imprimí y repartí carteles">
            <p style="margin:0 0 8px;">
                Pegá carteles en tu zona y en barrios cercanos. Muchas mascotas vuelven a casa gracias a los carteles colocados durante las primeras horas.
            </p>
            <p style="margin:0;">
                Nuestro <a href="{{ route('poster-studio.index') }}" style="color:#df3328;font-weight:700;">generador de carteles</a> arma uno con toda la información importante y el número de caso <strong>MMN</strong>, para que quien lo vea pueda consultar la ficha siempre actualizada.
            </p>
        </x-emails.onboarding.step>

        <x-emails.onboarding.step number="2" title="Ampliá la difusión en redes y grupos zonales">
            <p style="margin:0;">
                Compartí el caso en Instagram, Facebook, agrupaciones, proteccionistas y comunidades de tu zona. Indicá siempre el número de caso MMN para que la información pueda identificarse y mantenerse ordenada.
            </p>
        </x-emails.onboarding.step>

        @include('emails._community-step', ['number' => 3])

        <x-emails.onboarding.step number="4" title="Sumate a las caminatas solidarias">
            <p style="margin:0 0 8px;">
                Vecinos y familias de una misma zona salimos a recorrer juntos un trayecto para buscar a varias mascotas a la vez, pegar carteles y hablar con comercios y vecinos. Cuando las publicaciones ya no alcanzan, volver a la calle hace la diferencia.
            </p>
            <p style="margin:0;">
                Si activaste la opción al publicar, te vamos a contactar cuando se arme un grupo en tu zona. Si no, podés sumarte desde la ficha del caso. Conocé cómo funcionan en <a href="{{ route('search-walks.index') }}" style="color:#df3328;font-weight:700;">caminatas solidarias</a>.
            </p>
        </x-emails.onboarding.step>
    </x-emails.onboarding.section>

    <x-emails.onboarding.section title="Tu seguridad">
        <x-emails.onboarding.step number="5" title="Agendá nuestros contactos oficiales">
            <p style="margin:0;">
                Guardá nuestro correo y WhatsApp para comunicarte de forma segura y directa con Misión Mascota. El WhatsApp es un canal de soporte: respondemos lo antes posible, pero no está preparado para atender urgencias.
            </p>
        </x-emails.onboarding.step>

        <x-emails.onboarding.step number="6" title="Protegé tu seguridad">
            <p style="margin:0;">
                Si publicaste tus datos en redes, podrías recibir mensajes de personas que intenten pedirte dinero, estafarte o acceder a tus cuentas. No compartas códigos ni datos personales y, ante cualquier duda, escribinos.
            </p>
        </x-emails.onboarding.step>
    </x-emails.onboarding.section>

    <x-emails.onboarding.section title="Mientras dure la búsqueda">
        <x-emails.onboarding.step number="7" title="Revisá la ficha de tu caso">
            <p style="margin:0;">
                Todas las novedades aparecen primero ahí. La ficha se actualiza sola cuando encontramos posibles coincidencias, avistajes u otros datos que podrían ayudarte.
            </p>
        </x-emails.onboarding.step>

        <x-emails.onboarding.step number="8" title="Mantené tu publicación vigente">
            <p style="margin:0;">
                La publicación vence, pero podés renovarla sin cargo todas las veces que haga falta. Cada vez que iniciás sesión se renueva automáticamente: así sabemos que seguís buscando y podemos contactarte rápido si aparece algo.
            </p>
        </x-emails.onboarding.step>

        <x-emails.onboarding.step number="9" title="Avisanos cuando tengas novedades">
            <p style="margin:0;">
                Si tu mascota aparece o recibís información importante, avisanos lo antes posible. Así actualizamos o cerramos el caso y concentramos el esfuerzo en las familias que siguen buscando.
            </p>
        </x-emails.onboarding.step>
    </x-emails.onboarding.section>

    <x-slot:closing>
        <p style="margin:0;">
            Estamos con vos en cada paso. Cada acción suma para que <strong>{{ $post->pet_name ?? 'tu mascota' }}</strong> vuelva pronto a casa.
        </p>
    </x-slot:closing>
</x-emails.onboarding.layout>
