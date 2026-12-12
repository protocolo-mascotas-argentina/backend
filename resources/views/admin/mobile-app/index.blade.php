@extends('layouts.dashboard')

@section('title', 'App móvil - Misión Mascota')

@section('heading', 'App móvil')
@section('subheading', 'Casos que las familias mandan desde la app para publicarlos en el sitio, avistajes, y avisos que el sitio lleva entre teléfonos')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-9">
        <x-dashboard.panel title="Esperando el código">
            <p class="text-2xl font-bold">{{ $stats['pending'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Últimos 7 días">
            <p class="text-2xl font-bold">{{ $stats['lastWeek'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Publicados">
            <p class="text-2xl font-bold">{{ $stats['published'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Cerrados desde la app">
            <p class="text-2xl font-bold">{{ $stats['closed'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Avisos en espera">
            <p class="text-2xl font-bold">{{ $stats['knocks'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Avistajes (7 días)">
            <p class="text-2xl font-bold">{{ $stats['sightings'] }}</p>
            @if ($stats['sightingsPending'] > 0)
                <a href="{{ route('admin.quick-sightings.index', ['status' => 'por-revisar']) }}" class="dui-link text-sm">{{ $stats['sightingsPending'] }} por revisar</a>
            @endif
        </x-dashboard.panel>
        <x-dashboard.panel title="Constancias de la red (7 días)">
            <p class="text-2xl font-bold">{{ $stats['carries'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Teléfonos activos (7 días)">
            <p class="text-2xl font-bold">{{ $stats['statPhones'] }}</p>
            <a href="{{ route('admin.mobile-app.stats') }}" class="dui-link text-sm">Estadísticas</a>
        </x-dashboard.panel>
        <x-dashboard.panel title="Teléfonos vinculados">
            <p class="text-2xl font-bold">{{ $stats['staffPhones'] }}</p>
            @if ($settings->accountLink)
                <a href="{{ route('app-link.show') }}" class="dui-link text-sm">Vincular el mío</a>
            @endif
        </x-dashboard.panel>
    </div>

    <form action="{{ route('admin.mobile-app.update') }}" method="POST" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Ajustes" subtitle="Nada se publica hasta que la familia confirma su e-mail con el código. Los casos sin confirmar se borran a los 7 días.">
            <x-dashboard.checkbox
                name="accept_submissions"
                label="Recibir casos desde la app"
                hint="Apagado, la app esconde «Publicar en misionmascota.org» y el sitio rechaza casos nuevos. Los códigos pendientes y los cierres siguen funcionando."
                :checked="$settings->acceptSubmissions"
                submit-false />
            <x-dashboard.checkbox
                name="relay_knocks"
                label="Llevar avisos entre teléfonos"
                hint="Los teléfonos que lo activan en Ajustes dejan acá sus avisos y respuestas, y buscan los suyos. El sitio no puede leerlos: van cifrados para quien los recibe. Se borran a los 60 días. Apagado, rechaza avisos nuevos; los guardados se siguen entregando."
                :checked="$settings->relayKnocks"
                submit-false />
            <x-dashboard.checkbox
                name="accept_sightings"
                label="Recibir avistajes desde la app"
                hint="Los animales que la gente marca como vistos en la app llegan como avistamientos rápidos, sin cuenta ni contacto, para revisarlos como los del formulario. Cada teléfono puede apagarlo en Ajustes. Apagado, el sitio rechaza avistajes nuevos y la app deja de mandarlos."
                :checked="$settings->acceptSightings"
                submit-false />
            <x-dashboard.checkbox
                name="review_sightings"
                label="Revisar los avistajes de la app antes de mostrarlos"
                hint="Encendido, cada avistaje de la app llega visible solo para el equipo y espera que alguien lo apruebe (desde ahí lo ven los usuarios registrados) o lo rechace (sigue oculto). Apagado, llegan visibles para los registrados, sin revisión."
                :checked="$settings->reviewSightings"
                submit-false />
            <x-dashboard.input name="sighting_review_hours" label="Horas hasta aprobarse solo"
                hint="Un avistaje que nadie revisó en este plazo se aprueba solo, para que un fin de semana con poco equipo no esconda avistajes frescos a las familias. 0: nunca."
                type="number" min="0" max="720" required class="w-40" :value="$settings->sightingReviewHours" />
            <x-dashboard.checkbox
                name="accept_reports"
                label="Recibir denuncias desde la app"
                hint="Quien recibe un caso inapropiado, falso o una estafa puede denunciarlo: llega con su texto y sus fotos chicas a Denuncias de la app, y desde ahí se puede quitar de todos los teléfonos. Apagado, el sitio rechaza denuncias nuevas; lo ya quitado sigue llegando a los teléfonos."
                :checked="$settings->acceptReports"
                submit-false />
            <x-dashboard.checkbox
                name="accept_carries"
                label="Recibir constancias de la red de teléfonos"
                hint="Los teléfonos mandan qué casos publicados acá pasaron de mano en mano (las dos claves firman). Con las velitas de la red encendidas (en Velitas), cada teléfono nuevo enciende una y suficientes suben el caso en el muro. Apagado, el sitio las rechaza y la app deja de mandarlas."
                :checked="$settings->acceptCarries"
                submit-false />
            <x-dashboard.checkbox
                name="account_link"
                label="Vincular la app a las cuentas"
                hint="Cualquier cuenta vincula la app de su teléfono desde Mi cuenta → App del teléfono, con un código. Sus avistajes se publican sin esperar la revisión si la cuenta tiene el e-mail verificado, no está bloqueada y no le rechazaron un avistaje en los últimos 30 días; quedan a su nombre. Quien gestiona publicaciones además revisa avistajes desde la app. Apagado, no se vinculan teléfonos nuevos."
                :checked="$settings->accountLink"
                submit-false />
            <x-dashboard.checkbox
                name="accept_stats"
                label="Recibir estadísticas de uso de la app"
                hint="Cada teléfono manda una vez por día cuánto se usó la app, cuántos casos tiene y cuántos pasaron de teléfono en teléfono, con su provincia y un área de unos 30 km, y los casos con un código cifrado. Sin clave del teléfono, nombres ni contactos. Cada persona puede apagarlo en Ajustes. Antes de encenderlo, la política de privacidad tiene que mencionarlo. Apagado, el sitio las rechaza y los teléfonos las guardan hasta 30 días."
                :checked="$settings->acceptStats"
                submit-false />
        </x-dashboard.panel>

        <div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
        </div>
    </form>
@endsection
