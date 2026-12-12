@extends('layouts.landing')

@section('title', 'Claves de intercambio - Misión Mascota')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')

    @include('landing.header')

    <div class="min-h-screen bg-white py-16 text-gray-700 dark:bg-gray-900 dark:text-gray-300">
        <div class="mx-auto flex max-w-3xl flex-col gap-10 px-4 sm:px-6">

            <header class="flex flex-col gap-3">
                <a href="{{ route('developers.index') }}" class="font-mono text-xs uppercase tracking-widest text-gray-500 hover:underline dark:text-gray-400">Desarrolladores</a>
                <h1 class="text-3xl font-semibold text-gray-900 dark:text-white">Claves de intercambio</h1>
                <p>
                    Para que tu plataforma intercambie casos con Misión Mascota mediante
                    <a href="{{ route('developers.exchange') }}" class="underline">MEIDAM-AR Intercambio</a>.
                    Revisamos cada pedido a mano mientras el protocolo es un borrador.
                </p>
            </header>

            @if (session('success'))
                <p class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-200">{{ session('success') }}</p>
            @endif

            @if (session('exchange_key'))
                <div class="flex flex-col gap-2 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200">
                    <p class="font-semibold">Tu clave nueva. Copiala ahora: no la vamos a volver a mostrar.</p>
                    <code class="block break-all rounded bg-white p-3 font-mono text-gray-900 dark:bg-gray-900 dark:text-gray-100">{{ session('exchange_key') }}</code>
                    <p>Viaja en la cabecera <code class="font-mono">Authorization: Bearer &lt;clave&gt;</code>. Generar otra invalida esta.</p>
                </div>
            @endif

            @foreach ($partners as $partner)
                <section class="flex flex-col gap-3 rounded-lg border border-gray-200 p-5 dark:border-gray-700">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $partner->name }} <span class="font-mono text-sm font-normal text-gray-500 dark:text-gray-400">{{ $partner->publisher }}</span></h2>
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $partner->status->badgeClass() }}">{{ $partner->status->label() }}</span>
                    </div>
                    @if ($partner->isActive())
                        <p class="text-sm">Permisos: <span class="font-mono">{{ implode(', ', $partner->abilities ?? []) }}</span></p>
                        @if ($partner->needsWriteTerms())
                            <form method="POST" action="{{ route('developers.keys.write-terms', $partner) }}" class="flex flex-col gap-3 rounded-md border border-sky-300 bg-sky-50 p-4 text-sm text-sky-900 dark:border-sky-700 dark:bg-sky-950 dark:text-sky-200">
                                @csrf
                                <p class="font-semibold">Para publicar casos encontrados (cases:write) falta un paso.</p>
                                <label class="flex items-start gap-3">
                                    <input type="checkbox" name="write_terms" value="1" class="mt-1">
                                    <span>
                                        Solo vamos a enviar casos cuya persona responsable aceptó que se compartan, y vamos a retirarlos
                                        (<code class="font-mono">DELETE /cases/inbound/{id}</code>) dentro de las 24 horas en que lo pida o en que el caso deje de compartirse.
                                        Misión Mascota puede retener o rechazar cualquier caso. Ver las <a href="{{ route('developers.exchange') }}#obligaciones" class="underline" target="_blank">obligaciones del protocolo</a>.
                                    </span>
                                </label>
                                @error('write_terms')
                                    <p class="text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                                <button type="submit" class="self-start rounded-md bg-sky-700 px-4 py-2 font-semibold text-white hover:bg-sky-600">Aceptar las condiciones de publicación</button>
                            </form>
                        @elseif ($partner->canPush())
                            <p class="text-sm">Condiciones de publicación aceptadas el {{ $partner->write_terms_accepted_at->format('d/m/Y') }}.</p>
                        @endif
                        <form method="POST" action="{{ route('developers.keys.issue', $partner) }}">
                            @csrf
                            <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200">Generar clave</button>
                        </form>
                    @elseif ($partner->isPending())
                        <p class="text-sm">Estamos revisando el pedido.</p>
                    @else
                        <p class="text-sm">El acceso está {{ mb_strtolower($partner->status->label()) }}. Escribinos a {{ config('biz.contact_email') }} si creés que es un error.</p>
                    @endif
                </section>
            @endforeach

            @if ($partners->isEmpty())
                <section class="flex flex-col gap-4">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Pedir acceso</h2>
                    <form method="POST" action="{{ route('developers.keys.store') }}" class="flex flex-col">
                        @csrf
                        <x-input id="name" name="name" label="Nombre de la plataforma" required />
                        <x-input id="publisher" name="publisher" label="Dominio" placeholder="miplataforma.org" required help="Es su identidad en el protocolo: debe servir /.well-known/meidam.json." />
                        <x-input id="contact_email" name="contact_email" type="email" label="Correo del equipo técnico" required />
                        <x-textarea id="purpose" name="purpose" label="¿Para qué van a usar los datos?" required />

                        <label class="mb-6 flex items-start gap-3 text-sm">
                            <input type="checkbox" name="terms" value="1" class="mt-1" @checked(old('terms'))>
                            <span>
                                Acepto las <a href="{{ route('developers.exchange') }}#obligaciones" class="underline" target="_blank">obligaciones del protocolo</a>:
                                usar los datos solo para reunir mascotas con sus familias, mostrar su origen, no revenderlos y borrar cada caso dentro de las 24 horas en que se pida.
                            </span>
                        </label>

                        @if ($errors->any())
                            <ul class="mb-4 list-disc pl-5 text-sm text-red-600 dark:text-red-400">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <button type="submit" class="self-start rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200">Enviar pedido</button>
                    </form>
                </section>
            @endif

        </div>
    </div>

@endsection
