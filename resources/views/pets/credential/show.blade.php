@extends('layouts.landing')

@section('title', $showsIdentity ? "IDM {$credential->pet_name}" : 'IDM · Misión Mascota')

@push('head')
<style @cspNonce type="text/css">
.faded-background {
    background-blend-mode: overlay;
    background-color: rgba(255, 255, 255, 0.88);
}
</style>
@endpush

@section('content')

@include('landing.header')

<div class="{{ $background ? 'faded-background' : '' }} bg-gray-100 dark:bg-gray-900"
     @if($background) style="background-image: url('{{ $background->getThumbnailURL() }}'); background-repeat: repeat;" @endif>

    <div class="mx-auto max-w-3xl px-4 py-10">

        @if(session('success'))
            <div class="dui-alert dui-alert-success mb-6">{{ session('success') }}</div>
        @endif

        {{-- Encabezado del documento --}}
        <div class="mb-6 rounded-2xl border-2 border-indigo-600 bg-white/90 px-6 py-5 text-center shadow-lg dark:border-indigo-400 dark:bg-gray-800/90">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600 dark:text-indigo-300">Identificación de Mascota</p>
            <p class="mt-1 text-4xl font-bold tracking-wide text-gray-800 dark:text-white">{{ $credential->reference() }}</p>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Documento extraoficial emitido por Misión Mascota</p>

            <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                <span class="dui-badge {{ $status->badgeClass() }}">{{ $status->label() }}</span>
                @if($credential->expires_at)
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $status === \App\Utils\Enums\CredentialStatus::Active ? 'Vigente hasta' : 'Venció el' }}
                        {{ $credential->expires_at->format('d/m/Y') }}
                    </span>
                @endif
            </div>
        </div>

        @if(! $showsData)
            {{-- Vencida más allá de la gracia, o anulada: no se muestran datos --}}
            <div class="rounded-2xl bg-white p-8 text-center shadow dark:bg-gray-800">
                <div class="mb-4 text-5xl">🪪</div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Este IDM no está vigente</h1>
                <p class="mt-3 text-gray-600 dark:text-gray-300">
                    Los datos de la mascota y de su familia no se muestran mientras el documento esté vencido.
                    No se borró nada: al renovarlo, la ficha vuelve tal como estaba.
                </p>

                @if($isOwner)
                    <a href="{{ route('credential.renew.show', ['petCredential' => $credential->token]) }}"
                       class="dui-btn dui-btn-primary mt-6">Renovar el IDM</a>
                @endif
            </div>

        @elseif($showsIdentity)
            @if($status === \App\Utils\Enums\CredentialStatus::Grace)
                <div class="dui-alert dui-alert-warning mb-6">
                    <span>Este documento está <strong>vencido</strong>. Sigue visible durante el período de gracia.</span>
                </div>
            @endif

            <div class="grid gap-6 sm:grid-cols-12">

                {{-- Identidad --}}
                <div class="sm:col-span-5">
                    <div class="rounded-2xl bg-white p-6 text-center shadow dark:bg-gray-800">
                        <img src="{{ $credential->getThumbnailURL() }}"
                             alt="{{ $credential->pet_name }}"
                             class="mx-auto mb-4 h-56 w-56 rounded-full bg-gray-200 object-cover">

                        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">{{ $credential->pet_name }}</h1>
                        <p class="mt-1 text-gray-600 dark:text-gray-300">{{ $pet?->breed }}</p>

                        <dl class="mt-6 space-y-3 text-left text-sm">
                            <div class="flex justify-between gap-4">
                                <dt class="text-gray-500 dark:text-gray-400">Sexo</dt>
                                <dd class="font-semibold text-gray-900 dark:text-white">{{ $credential->gender === 'F' ? 'Hembra' : 'Macho' }}</dd>
                            </div>
                            @if($pet?->date_of_birth)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Nacimiento (est.)</dt>
                                    <dd class="font-semibold text-gray-900 dark:text-white">{{ $pet->date_of_birth->format('m/Y') }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between gap-4">
                                <dt class="text-gray-500 dark:text-gray-400">Junto a su familia desde</dt>
                                <dd class="font-semibold text-gray-900 dark:text-white">{{ $credential->joined_at?->format('m/Y') }}</dd>
                            </div>
                            @if($pet?->weight_kg || $pet?->height_cm)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Peso y altura</dt>
                                    <dd class="font-semibold text-gray-900 dark:text-white">
                                        {{ collect([$pet->weight_kg ? $pet->weight_kg.' kg' : null, $pet->height_cm ? $pet->height_cm.' cm' : null])->filter()->implode(' · ') }}
                                    </dd>
                                </div>
                            @endif
                            @if($pet?->coat_pattern || $pet?->coat_length)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Pelaje</dt>
                                    <dd class="text-right font-semibold text-gray-900 dark:text-white">{{ $pet->coat_pattern?->label() }}</dd>
                                </div>
                            @endif
                            @if($pet?->ear_type)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Orejas</dt>
                                    <dd class="text-right font-semibold text-gray-900 dark:text-white">{{ $pet->ear_type->label() }}</dd>
                                </div>
                            @endif
                            @if($pet?->tail_type)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Cola</dt>
                                    <dd class="text-right font-semibold text-gray-900 dark:text-white">
                                        {{ $pet->tail_type->label() }}
                                        @if($pet->tail_notes)
                                            <span class="block text-xs font-normal text-gray-500 dark:text-gray-400">{{ $pet->tail_notes }}</span>
                                        @endif
                                    </dd>
                                </div>
                            @endif
                            @if($credential->microchip_id)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Microchip</dt>
                                    <dd class="font-mono text-xs font-semibold text-gray-900 dark:text-white">{{ $credential->microchip_id }}</dd>
                                </div>
                            @endif
                            @if($credential->tattoo_code)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Tatuaje</dt>
                                    <dd class="font-mono text-xs font-semibold text-gray-900 dark:text-white">{{ $credential->tattoo_code }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between gap-4">
                                <dt class="text-gray-500 dark:text-gray-400">Zona</dt>
                                <dd class="font-semibold text-gray-900 dark:text-white">
                                    {{ collect([$credential->location?->city, $credential->location?->state])->filter()->implode(', ') }}
                                </dd>
                            </div>
                        </dl>

                        @if($pet)
                            <div class="mt-6">
                                <p class="mb-2 text-xs uppercase tracking-wide text-gray-400">Color de pelaje</p>
                                <x-coat-colors-label :coatColor1="$pet->coat_color_1" :coatColor2="$pet->coat_color_2" :coatColor3="$pet->coat_color_3" />
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Contacto y detalles --}}
                <div class="sm:col-span-7 space-y-6">

                    <div class="rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">¿Encontraste a {{ $credential->pet_name }}?</h2>

                        @if($contactRevealed && $credential->contact)
                            <p class="mt-2 text-gray-600 dark:text-gray-300">Contactá a su familia:</p>
                            <dl class="mt-4 space-y-2 text-sm">
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Familia</dt>
                                    <dd class="font-semibold text-gray-900 dark:text-white">{{ $credential->contact->firstname }}</dd>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Teléfono</dt>
                                    <dd class="font-semibold text-gray-900 dark:text-white">{{ $credential->contact->mobile }}</dd>
                                </div>
                            </dl>
                        @else
                            <p class="mt-2 text-gray-600 dark:text-gray-300">
                                Esta mascota tiene familia. Pedí sus datos de contacto: le avisamos en el momento
                                y queda registrado quién consultó.
                            </p>

                            <form method="post" action="{{ route('pet.credential.reveal', ['petCredential' => $credential->token]) }}" class="mt-4">
                                @csrf
                                <button type="submit" class="dui-btn dui-btn-primary w-full">Ver datos de contacto</button>
                            </form>
                        @endif
                    </div>

                    @if($pet?->description)
                        <div class="rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
                            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Señas particulares</h2>
                            <p class="mt-2 whitespace-pre-line text-gray-600 dark:text-gray-300">{{ $pet->description }}</p>
                        </div>
                    @endif

                    @if(count($photos) > 0)
                        <div class="rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
                            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Fotos de identificación</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Los ángulos que cargó su familia al emitir el documento.</p>

                            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach($photos as $photo)
                                    <figure>
                                        <img src="{{ $photo['url'] }}" alt="{{ $photo['label'] ?? $credential->pet_name }}"
                                             class="aspect-square w-full rounded-xl object-cover">
                                        @if($photo['label'])
                                            <figcaption class="mt-1 text-center text-xs text-gray-500 dark:text-gray-400">{{ $photo['label'] }}</figcaption>
                                        @endif
                                    </figure>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($credential->sterilized_at || $credential->rabies_vaccinated_at || $credential->health_book_number)
                        <div class="rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
                            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Registros sanitarios</h2>
                            <dl class="mt-3 space-y-2 text-sm">
                                @if($credential->sterilized_at)
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-gray-500 dark:text-gray-400">Castración</dt>
                                        <dd class="text-right font-semibold text-gray-900 dark:text-white">
                                            {{ $credential->sterilized_at->format('m/Y') }}
                                            @if($credential->sterilized_by)
                                                <span class="block text-xs font-normal text-gray-500 dark:text-gray-400">{{ $credential->sterilized_by }}</span>
                                            @endif
                                        </dd>
                                    </div>
                                @endif
                                @if($credential->rabies_vaccinated_at)
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-gray-500 dark:text-gray-400">Última antirrábica</dt>
                                        <dd class="font-semibold text-gray-900 dark:text-white">{{ $credential->rabies_vaccinated_at->format('m/Y') }}</dd>
                                    </div>
                                @endif
                                @if($credential->health_book_number)
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-gray-500 dark:text-gray-400">Libreta sanitaria</dt>
                                        <dd class="font-mono text-xs font-semibold text-gray-900 dark:text-white">{{ $credential->health_book_number }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    @endif

                    @if($credential->health_notes)
                        <div class="rounded-2xl bg-amber-50 p-6 shadow dark:bg-amber-900/20">
                            <h2 class="text-lg font-bold text-amber-900 dark:text-amber-100">Salud</h2>
                            <p class="mt-2 whitespace-pre-line text-amber-900/90 dark:text-amber-100/90">{{ $credential->health_notes }}</p>
                        </div>
                    @endif

                    @if($credential->personality_notes)
                        <div class="rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
                            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Cómo tratarla</h2>
                            <p class="mt-2 whitespace-pre-line text-gray-600 dark:text-gray-300">{{ $credential->personality_notes }}</p>
                        </div>
                    @endif

                    @if($credential->story)
                        <div class="rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
                            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Su historia</h2>
                            <p class="mt-2 whitespace-pre-line text-gray-600 dark:text-gray-300">{{ $credential->story }}</p>
                        </div>
                    @endif
                </div>
            </div>

        @else
            {{-- Exposición apagada, o comunidad sin sesión --}}
            <div class="rounded-2xl bg-white p-8 shadow dark:bg-gray-800">
                <div class="text-center">
                    <div class="mb-4 text-5xl">🔒</div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">IDM válido · ficha privada</h1>
                    <p class="mt-3 text-gray-600 dark:text-gray-300">
                        @if($credential->exposure === \App\Utils\Enums\CredentialExposure::Comunidad)
                            Esta familia eligió mostrar la ficha sólo a personas con cuenta en Misión Mascota.
                            Iniciá sesión, o dejales un mensaje acá abajo.
                        @else
                            Esta familia eligió no mostrar ningún dato. Si encontraste a esta mascota,
                            dejales un mensaje: se lo hacemos llegar ahora mismo.
                        @endif
                    </p>
                </div>

                <form method="post" action="{{ route('pet.credential.message', ['petCredential' => $credential->token]) }}" class="mt-8 space-y-4">
                    @csrf

                    @include('_validation-errors')

                    <x-input id="finder_name" label="Tu nombre" name="finder_name" placeholder="Cómo te llamás" />
                    <x-input id="finder_phone" label="Tu teléfono" name="finder_phone" placeholder="Para que puedan llamarte" />
                    <x-textarea id="message" name="message" label="Mensaje para la familia" rows="4"
                                placeholder="Dónde está la mascota, cómo se la ve, cómo pueden ubicarte." />

                    @include('_recaptcha')

                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Tu nombre, tu teléfono y tu mensaje se los enviamos a la familia para que pueda
                        responderte. No los publicamos ni se los damos a nadie más.
                        <a href="{{ route('privacy') }}" class="underline">Cómo tratamos tus datos</a>.
                    </p>

                    <button type="submit" class="dui-btn dui-btn-primary w-full">Avisar a la familia</button>
                </form>
            </div>
        @endif

        {{-- Herramientas de la familia --}}
        @if($isOwner)
            <div class="mt-8 rounded-2xl border border-indigo-200 bg-white p-6 shadow dark:border-indigo-900 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Tu IDM</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Sólo vos ves esta sección.</p>

                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ route('pet.credential.pdf', ['petCredential' => $credential->token]) }}" class="dui-btn dui-btn-primary">
                        Descargar credencial (PDF)
                    </a>
                    <a href="{{ route('credential.edit', ['petCredential' => $credential->token]) }}" class="dui-btn dui-btn-outline">
                        Editar ficha
                    </a>
                    <a href="{{ route('credential.renew.show', ['petCredential' => $credential->token]) }}" class="dui-btn dui-btn-outline">
                        Renovar
                    </a>
                    <a href="{{ route('credential.report-lost', ['petCredential' => $credential->token]) }}" class="dui-btn dui-btn-error dui-btn-outline">
                        Publicar como perdida
                    </a>
                </div>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                    Si {{ $credential->pet_name }} se pierde, el aviso sale con todos estos datos ya cargados.
                </p>

                <form method="post" action="{{ route('credential.settings.update', ['petCredential' => $credential->token]) }}" class="mt-6 space-y-3">
                    @csrf
                    @method('PUT')

                    <p class="text-sm font-semibold text-gray-900 dark:text-white">¿Cuánto se ve de la ficha?</p>

                    @foreach(\App\Utils\Enums\CredentialExposure::cases() as $exposure)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-3 dark:border-gray-700">
                            <input type="radio" name="exposure" value="{{ $exposure->value }}" class="dui-radio mt-1"
                                   {{ $credential->exposure === $exposure ? 'checked' : '' }}>
                            <span>
                                <span class="block text-sm font-semibold text-gray-900 dark:text-white">{{ $exposure->label() }}</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $exposure->description() }}</span>
                            </span>
                        </label>
                    @endforeach

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-3 dark:border-gray-700">
                        <input type="checkbox" name="direct_access" value="1" class="dui-checkbox mt-1" {{ $credential->direct_access ? 'checked' : '' }}>
                        <span>
                            <span class="block text-sm font-semibold text-gray-900 dark:text-white">Acceso por número de IDM</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">
                                Cualquiera que pruebe números puede llegar a esta ficha. El QR funciona igual sin esto.
                            </span>
                        </span>
                    </label>

                    <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm">Guardar visibilidad</button>
                </form>
            </div>
        @endif

        <p class="mt-8 text-center text-xs text-gray-500 dark:text-gray-400">
            El IDM es un documento extraoficial emitido por Misión Mascota y no reemplaza ningún registro estatal.
        </p>
    </div>
</div>
@endsection
