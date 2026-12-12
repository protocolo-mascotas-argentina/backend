@extends('layouts.landing')

@section('content')

@include('landing.header')

<div class="bg-gray-50 py-12 sm:py-16 dark:bg-gray-900">
    <div class="mx-auto max-w-3xl px-6 lg:px-8">
        <p class="font-mono text-xs uppercase tracking-[0.25em] text-sky-700 dark:text-sky-400">Verificación de paquete</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">¿Es un paquete original de Misión Mascota?</h1>
        <p class="mt-3 text-gray-600 dark:text-gray-300">Ingresá el código impreso en las instrucciones para la imprenta, o escaneá su código QR.</p>

        <form method="GET" action="{{ route('calcos.verify.lookup') }}" class="mt-6 flex flex-wrap gap-3">
            <label class="sr-only" for="codigo">Código del paquete</label>
            <input id="codigo" type="text" name="codigo" required value="{{ $code }}" placeholder="MisionMascotaCalco-123"
                   class="min-w-[16rem] flex-1 rounded-xl border-gray-300 font-mono dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
            <button type="submit" class="rounded-xl bg-sky-700 px-6 py-2.5 font-semibold text-white transition hover:bg-sky-800 dark:bg-sky-500 dark:text-sky-950 dark:hover:bg-sky-400">Verificar</button>
        </form>

        @if($code !== null && $package === null)
            <div class="mt-8 rounded-2xl border border-red-200 bg-red-50 p-6 text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-100" role="alert">
                <p class="font-bold">No encontramos el código «{{ $code }}».</p>
                <p class="mt-1 text-sm">Revisá que esté bien escrito. Si lo copiaste de unas instrucciones impresas y no aparece, esos archivos no fueron emitidos por Misión Mascota.</p>
            </div>
        @endif

        @if($package)
            <section class="mt-8 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                @if($package->isRevoked())
                    <div class="bg-red-600 px-6 py-4 text-white">
                        <p class="font-mono text-xs uppercase tracking-widest text-red-100">{{ $package->code() }}</p>
                        <p class="mt-1 text-xl font-bold">Paquete revocado</p>
                        <p class="text-sm text-red-100">Misión Mascota retiró este paquete el {{ $package->revoked_at->format('d/m/Y') }}. No debe imprimirse.</p>
                    </div>
                @else
                    <div class="bg-emerald-600 px-6 py-4 text-white">
                        <p class="font-mono text-xs uppercase tracking-widest text-emerald-100">{{ $package->code() }}</p>
                        <p class="mt-1 text-xl font-bold">Paquete original de Misión Mascota</p>
                        <p class="text-sm text-emerald-100">
                            @if($package->expires_at->isFuture())
                                La descarga está disponible para su titular hasta el {{ $package->expires_at->format('d/m/Y') }}.
                            @else
                                La descarga venció el {{ $package->expires_at->format('d/m/Y') }}; los archivos emitidos siguen siendo válidos para imprimir.
                            @endif
                        </p>
                    </div>
                @endif

                <dl class="grid grid-cols-2 border-b border-gray-200 text-sm dark:border-gray-700">
                    <div class="border-r border-gray-200 px-6 py-3 dark:border-gray-700">
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">Titular</dt>
                        <dd class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $package->holder_label }}</dd>
                    </div>
                    <div class="px-6 py-3">
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">Emitido</dt>
                        <dd class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $package->created_at->format('d/m/Y') }}</dd>
                    </div>
                </dl>

                <div class="flex flex-col divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($package->versions as $version)
                        <div class="px-6 py-4">
                            <div class="flex flex-wrap items-baseline gap-2">
                                <p class="font-semibold text-gray-900 dark:text-white">{{ $version->calcoModel->name }}</p>
                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $version->label() }} · {{ $version->calcoModel->specSheet()[0]['value'] }}</span>
                                @if($version->calcoModel->currentVersion && ! $version->calcoModel->currentVersion->is($version))
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">
                                        Versión anterior · la vigente es {{ $version->calcoModel->currentVersion->label() }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-2 break-all font-mono text-[11px] text-gray-600 dark:text-gray-300">PNG SHA-256 {{ $version->sha256 }}</p>
                            @if($version->die_cut_sha256)
                                <p class="mt-1 break-all font-mono text-[11px] text-gray-600 dark:text-gray-300">Troquel SHA-256 {{ $version->die_cut_sha256 }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if($package->sha256)
                    <p class="break-all border-t border-gray-200 bg-gray-50 px-6 py-3 font-mono text-[11px] text-gray-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400">ZIP SHA-256 {{ $package->sha256 }}</p>
                @endif
            </section>

            <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                Comparación rápida: <span class="font-mono">sha256sum -c SHA256SUMS.txt</span> dentro de la carpeta del paquete.
                <a href="{{ route('store.calcos.print') }}" class="font-semibold text-sky-700 hover:underline dark:text-sky-400">Ver la ficha técnica</a>
            </p>
        @endif
    </div>
</div>

@endsection
