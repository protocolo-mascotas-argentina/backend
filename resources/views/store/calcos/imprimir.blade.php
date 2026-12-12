@extends('layouts.landing')

@section('content')

@include('landing.header')

<div class="bg-white dark:bg-gray-900">

    {{-- Hero --}}
    <div class="relative overflow-hidden bg-[#0b1d3a] py-16 sm:py-24">
        <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(rgba(186,230,253,0.07)_1px,transparent_1px),linear-gradient(90deg,rgba(186,230,253,0.07)_1px,transparent_1px)] bg-[length:24px_24px]" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-5xl px-6 lg:px-8">
            <p class="font-mono text-xs uppercase tracking-[0.25em] text-sky-300">Archivos para imprenta</p>
            <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
                Imprimí calcos de Misión Mascota<br>
                <span class="text-sky-300">idénticas al original</span>
            </h1>
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-sky-100/90">
                Te damos el archivo sin pérdida y la ficha técnica completa (medidas, sangrado, material y acabado)
                para que tu imprenta o diseñador gráfico reproduzca la calco exactamente como la hacemos nosotros.
            </p>
            @if(session('calcos'))
                <div class="mt-8 max-w-2xl rounded-xl border border-sky-400/40 bg-sky-400/10 px-4 py-3 text-sky-50" role="status">
                    {{ session('calcos') }}
                </div>
            @endif
            <div class="mt-8 flex flex-wrap items-start gap-6">
                <x-calcos.download-cta :access="$access" class="[&_p]:text-sky-200/80" />
                <a href="{{ route('store.calcos.index') }}" class="py-3 text-sm font-semibold text-sky-200 hover:text-white hover:underline">
                    ¿Preferís recibirlas impresas? Mirá los packs
                </a>
            </div>
        </div>
    </div>

    {{-- The person's packages --}}
    @if($access->state === \App\Enums\CalcoAccessState::Approved || $packages->isNotEmpty())
        <div id="paquetes" class="scroll-mt-24 border-b border-gray-200 bg-white py-14 dark:border-gray-800 dark:bg-gray-900">
            <div class="mx-auto grid max-w-5xl gap-10 px-6 lg:grid-cols-5 lg:px-8">
                <div class="lg:col-span-2">
                    <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Tus paquetes</h2>
                    @if($access->state === \App\Enums\CalcoAccessState::Approved)
                        <form method="POST" action="{{ route('store.calcos.print.packages.store') }}" class="mt-6 flex flex-col gap-4">
                            @csrf
                            @if($errors->any())
                                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200" role="alert">
                                    @foreach($errors->all() as $error)
                                        <p>{{ $error }}</p>
                                    @endforeach
                                </div>
                            @endif
                            <fieldset class="flex flex-col gap-2">
                                <legend class="font-mono text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">Modelos del paquete</legend>
                                @foreach($access->approvedModels as $approvedModel)
                                    <label class="flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-2.5 text-sm has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 dark:border-gray-700 dark:text-gray-100 dark:has-[:checked]:bg-emerald-950/40">
                                        <input type="checkbox" name="models[]" value="{{ $approvedModel->id }}" checked class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 dark:border-gray-600 dark:bg-gray-900">
                                        {{ $approvedModel->name }}
                                    </label>
                                @endforeach
                            </fieldset>
                            <div class="rounded-xl bg-gray-50 p-4 text-sm text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                <p class="font-semibold text-gray-900 dark:text-white">Condiciones de uso</p>
                                <div class="mt-2">@include('store.calcos._terms')</div>
                                <label class="mt-3 flex items-start gap-2 font-medium text-gray-900 dark:text-white">
                                    <input type="checkbox" name="terms" value="1" required class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 dark:border-gray-600 dark:bg-gray-900">
                                    Acepto las condiciones de uso de los archivos
                                </label>
                            </div>
                            <button type="submit" @disabled($packagesLeft < 1)
                                    class="rounded-xl bg-emerald-600 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-gray-300 dark:disabled:bg-gray-700">
                                Generar paquete
                            </button>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Te quedan {{ $packagesLeft }} este mes. Cada paquete se puede descargar durante {{ $packageDays }} días; después se borra del servidor.
                            </p>
                        </form>
                    @endif
                </div>

                <div class="lg:col-span-3">
                    @forelse($packages as $package)
                        <article class="mb-3 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                            <div class="flex flex-wrap items-center gap-3">
                                <p class="flex-1 font-mono text-sm font-semibold text-gray-900 dark:text-white">{{ $package->code() }}</p>
                                @if($package->isRevoked())
                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800 dark:bg-red-900/40 dark:text-red-200">Revocado</span>
                                @elseif($package->isDownloadable())
                                    <a href="{{ route('store.calcos.print.packages.download', $package) }}"
                                       class="rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-800 dark:bg-sky-500 dark:text-sky-950 dark:hover:bg-sky-400">
                                        Descargar ZIP
                                    </a>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">Descarga vencida</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                                {{ $package->contentsSummary() }}
                            </p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Generado el {{ $package->created_at->format('d/m/Y') }}
                                @if($package->isDownloadable())
                                    · vence el {{ $package->expires_at->format('d/m/Y') }}
                                @endif
                                · {{ $package->hits_count }} {{ $package->hits_count === 1 ? 'descarga' : 'descargas' }}
                                · <a href="{{ $package->verifyUrl() }}" class="underline">verificar</a>
                                @unless($package->isRevoked())
                                    · <a href="{{ route('store.calcos.print.packages.followup', $package) }}" class="underline">{{ $package->followup_answered_at ? 'cambiar lo que nos contaste' : 'contanos si las imprimiste' }}</a>
                                @endunless
                            </p>
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-gray-300 p-6 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            Todavía no generaste paquetes. Elegí los modelos, aceptá las condiciones y generá el tuyo.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- How it works --}}
    <div class="border-b border-gray-200 bg-gray-50 py-14 dark:border-gray-800 dark:bg-gray-800/50">
        <ol class="mx-auto grid max-w-5xl gap-8 px-6 sm:grid-cols-3 lg:px-8">
            <li class="flex gap-4">
                <span class="font-mono text-3xl font-bold text-sky-600 dark:text-sky-400">01</span>
                <div>
                    <p class="font-bold text-gray-900 dark:text-white">Pedí acceso</p>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Contanos dónde vas a pegar las calcos y cuántas pensás imprimir. Revisamos cada pedido.</p>
                </div>
            </li>
            <li class="flex gap-4">
                <span class="font-mono text-3xl font-bold text-sky-600 dark:text-sky-400">02</span>
                <div>
                    <p class="font-bold text-gray-900 dark:text-white">Descargá tu paquete</p>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Un ZIP con el PNG sin pérdida, el troquel y las instrucciones para la imprenta, con un código propio.</p>
                </div>
            </li>
            <li class="flex gap-4">
                <span class="font-mono text-3xl font-bold text-sky-600 dark:text-sky-400">03</span>
                <div>
                    <p class="font-bold text-gray-900 dark:text-white">Llevalo a imprimir</p>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">La imprenta sigue la ficha técnica y puede verificar que el archivo es el original.</p>
                </div>
            </li>
        </ol>
    </div>

    {{-- Models --}}
    <div class="py-16 sm:py-20">
        <div class="mx-auto flex max-w-6xl flex-col gap-20 px-6 lg:px-8">
            @forelse($models as $model)
                <section id="{{ $model->slug }}" class="grid gap-10 lg:grid-cols-5" aria-labelledby="{{ $model->slug }}-heading">
                    <div class="lg:col-span-3">
                        <x-calcos.blueprint :model="$model" :preview-url="$model->previewUrl()">
                            <dl class="grid grid-cols-2 border-t border-sky-200 font-mono text-[11px] uppercase tracking-wider sm:grid-cols-4 dark:border-sky-900">
                                <div class="border-b border-r border-sky-200 px-4 py-3 sm:border-b-0 dark:border-sky-900">
                                    <dt class="text-sky-600 dark:text-sky-400">Modelo</dt>
                                    <dd class="mt-1 truncate font-semibold normal-case tracking-normal">{{ $model->name }}</dd>
                                </div>
                                <div class="border-b border-sky-200 px-4 py-3 sm:border-b-0 sm:border-r dark:border-sky-900">
                                    <dt class="text-sky-600 dark:text-sky-400">Versión</dt>
                                    <dd class="mt-1 font-semibold">{{ $model->currentVersion->label() }}</dd>
                                </div>
                                <div class="border-r border-sky-200 px-4 py-3 dark:border-sky-900">
                                    <dt class="text-sky-600 dark:text-sky-400">Escala</dt>
                                    <dd class="mt-1 font-semibold">1:1 · mm</dd>
                                </div>
                                <div class="px-4 py-3">
                                    <dt class="text-sky-600 dark:text-sky-400">Fecha</dt>
                                    <dd class="mt-1 font-semibold">{{ $model->currentVersion->created_at->format('d/m/Y') }}</dd>
                                </div>
                            </dl>
                        </x-calcos.blueprint>
                    </div>

                    <div class="flex flex-col gap-8 lg:col-span-2">
                        <div>
                            <h2 id="{{ $model->slug }}-heading" class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $model->name }}</h2>
                            @if($model->description)
                                <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $model->description }}</p>
                            @endif
                        </div>

                        <div>
                            <h3 class="font-mono text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">Ficha técnica</h3>
                            <dl class="mt-3 divide-y divide-gray-200 rounded-xl border border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
                                @foreach($model->specSheet() as $row)
                                    <div class="grid grid-cols-5 gap-3 px-4 py-2.5">
                                        <dt class="col-span-2 text-gray-500 dark:text-gray-400">{{ $row['label'] }}</dt>
                                        <dd class="col-span-3 font-medium text-gray-900 dark:text-gray-100">{{ $row['value'] }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>

                        <div>
                            <h3 class="font-mono text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">Archivo maestro</h3>
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                PNG sin pérdida de {{ $model->currentVersion->width_px }} × {{ $model->currentVersion->height_px }} px
                                ({{ $model->effectiveDpi($model->currentVersion->width_px, $model->currentVersion->height_px) }} dpi efectivos).
                            </p>
                            <p class="mt-2 break-all rounded-lg bg-gray-100 px-3 py-2 font-mono text-[11px] text-gray-700 dark:bg-gray-800 dark:text-gray-300" title="SHA-256 del PNG">
                                SHA-256 {{ $model->currentVersion->sha256 }}
                            </p>
                        </div>
                    </div>

                    <div class="lg:col-span-5">
                        <h3 class="font-mono text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">Acabado de impresión</h3>
                        <x-calcos.finish-swatches :model="$model" class="mt-4" />
                    </div>
                </section>
            @empty
                <div class="mx-auto max-w-xl rounded-2xl border border-dashed border-gray-300 p-10 text-center dark:border-gray-700">
                    <p class="font-semibold text-gray-900 dark:text-white">Estamos preparando los archivos</p>
                    <p class="mt-2 text-gray-600 dark:text-gray-300">Muy pronto vas a encontrar acá los modelos de calcos listos para imprimir.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- For the print shop --}}
    <div class="bg-gray-50 py-16 dark:bg-gray-800/50">
        <div class="mx-auto grid max-w-5xl gap-10 px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Para la imprenta</h2>
                <ul class="mt-6 flex flex-col gap-3 text-gray-700 dark:text-gray-300">
                    <li class="flex gap-3"><span class="font-mono text-sky-600 dark:text-sky-400">→</span> Imprimir al 100 %, sin reescalar ni recomprimir el PNG.</li>
                    <li class="flex gap-3"><span class="font-mono text-sky-600 dark:text-sky-400">→</span> Respetar el sangrado y cortar sobre la línea del troquel.</li>
                    <li class="flex gap-3"><span class="font-mono text-sky-600 dark:text-sky-400">→</span> No agregar logos, textos ni marcas al diseño.</li>
                    <li class="flex gap-3"><span class="font-mono text-sky-600 dark:text-sky-400">→</span> Comparar el SHA-256 del archivo con el publicado acá.</li>
                </ul>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-6 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                <p class="font-semibold text-gray-900 dark:text-white">Uso de los archivos</p>
                <p class="mt-2">Los archivos son para difundir Misión Mascota: no se venden, no se modifican y no se comparten fuera de la imprenta que los imprime. Cada paquete lleva un código que lo identifica.</p>
            </div>
        </div>
    </div>

</div>

@endsection
