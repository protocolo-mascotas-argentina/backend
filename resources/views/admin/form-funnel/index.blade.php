@extends('layouts.admin')

@section('title', 'Embudo de formularios')

@section('content')
    <div class="container mx-auto p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between mb-6">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Embudo de formularios</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    De cada familia que abre el formulario de perdido o encontrado: hasta dónde llega, qué pregunta la frena y cuántas publican.
                </p>
                <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">
                    Formularios abiertos desde el {{ $since->translatedFormat('d/m/Y') }}.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($kinds as $value => $label)
                    <a href="{{ route('admin.form-funnel.index', ['days' => $days, 'kind' => $value]) }}"
                       class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ $kind === $value ? 'bg-orange-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20' }}">
                        {{ $label }}
                    </a>
                @endforeach
                <span class="w-px bg-gray-200 dark:bg-gray-700"></span>
                @foreach($periods as $period)
                    <a href="{{ route('admin.form-funnel.index', ['days' => $period, 'kind' => $kind]) }}"
                       class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ $days === $period ? 'bg-orange-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20' }}">
                        {{ $period }} días
                    </a>
                @endforeach
            </div>
        </div>

        @if(empty($variants))
            <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4">
                <p class="text-sm text-amber-800 dark:text-amber-300">
                    Todavía no hay formularios abiertos en el período. El embudo empieza a contar cuando se sirve la página del formulario.
                </p>
            </div>
        @endif

        <div class="flex flex-col gap-8">
            @foreach($variants as $row)
                <section class="flex flex-col gap-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $row['label'] }}</h2>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                            <div class="text-sm text-gray-500 dark:text-gray-400">Abiertos</div>
                            <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($row['opened']) }}</div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                            <div class="text-sm text-gray-500 dark:text-gray-400">Publicados</div>
                            <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($row['submitted']) }}</div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                            <div class="text-sm text-gray-500 dark:text-gray-400">Conversión</div>
                            <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $row['conversion'] }}%</div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                            <div class="text-sm text-gray-500 dark:text-gray-400">Retomaron un borrador</div>
                            <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($row['resumed']) }}</div>
                        </div>
                    </div>

                    @if(! empty($row['review']))
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5">
                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Cuenta y revisión</h3>
                            <dl class="grid grid-cols-2 gap-4 sm:grid-cols-5">
                                @foreach($row['review'] as $review)
                                    <div>
                                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $review['label'] }}</dt>
                                        <dd class="mt-1 text-xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($review['count']) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endif

                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Hasta dónde llegan</h3>
                        @if(empty($row['steps']))
                            <p class="text-gray-500 dark:text-gray-400 text-sm">El navegador todavía no reportó pasos.</p>
                        @else
                            <div class="flex flex-col gap-4">
                                @foreach($row['steps'] as $step)
                                    <div>
                                        <div class="flex justify-between text-sm mb-1">
                                            <span class="text-gray-700 dark:text-gray-300">{{ $step['label'] }}</span>
                                            <span class="text-gray-900 dark:text-gray-100 font-medium">
                                                {{ $step['share'] }}%
                                                <span class="text-gray-400 dark:text-gray-500 font-normal">· {{ number_format($step['reached']) }}</span>
                                            </span>
                                        </div>
                                        <div class="h-2 rounded bg-gray-100 dark:bg-gray-700">
                                            <div class="h-2 rounded bg-orange-500" style="width: {{ $step['share'] }}%"></div>
                                        </div>
                                        @if(! empty($step['blockers']))
                                            <div class="mt-2 flex flex-wrap gap-2">
                                                @foreach($step['blockers'] as $blocker)
                                                    <span class="inline-flex items-center gap-1 rounded bg-red-50 dark:bg-red-900/20 px-2 py-0.5 text-xs text-red-700 dark:text-red-300">
                                                        <span class="font-mono">{{ $blocker['field'] }}</span>
                                                        <span class="text-red-500 dark:text-red-400">× {{ $blocker['count'] }}</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            <p class="mt-4 text-xs text-gray-400 dark:text-gray-500">
                                En rojo, las preguntas que frenaron el paso: cuántos formularios no pudieron avanzar por esa respuesta al menos una vez.
                            </p>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    </div>
@endsection
