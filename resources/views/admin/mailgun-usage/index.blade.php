@extends('layouts.admin')

@section('title', 'Envío de emails (Mailgun)')

@section('content')
    <div class="container mx-auto p-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between mb-6">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Envío de emails (Mailgun)</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Consumo del límite mensual y volumen enviado.
                    @if($domain)
                        Dominio: <span class="font-mono">{{ $domain }}</span>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($ranges as $value => $label)
                    <a href="{{ route('admin.mailgun-usage.index', ['range' => $value]) }}"
                       class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ $range === (string) $value ? 'bg-orange-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        @unless($configured)
            <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 dark:border-amber-700 dark:bg-amber-900/20 p-4 text-sm text-amber-800 dark:text-amber-200">
                Mailgun no está configurado. Definí <span class="font-mono">MAILGUN_DOMAIN</span> y <span class="font-mono">MAILGUN_SECRET</span>.
            </div>
        @endunless

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Límite mensual</div>
                <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">
                    {{ $monthlyLimit ? number_format($monthlyLimit['limit']) : '—' }}
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Enviados en el período de límite</div>
                <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">
                    {{ $monthlyLimit ? number_format($monthlyLimit['current']) : '—' }}
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Restantes</div>
                <div class="mt-1 text-3xl font-bold {{ $monthlyLimit && $monthlyLimit['percent'] >= 90 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">
                    {{ $monthlyLimit ? number_format($monthlyLimit['remaining']) : '—' }}
                </div>
            </div>
        </div>

        @if($monthlyLimit)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5 mb-8">
                <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300 mb-2">
                    <span>Consumo del límite personalizado</span>
                    <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $monthlyLimit['percent'] }}%</span>
                </div>
                <div class="w-full h-3 rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden">
                    <div class="h-3 rounded-full {{ $monthlyLimit['percent'] >= 90 ? 'bg-red-500' : ($monthlyLimit['percent'] >= 75 ? 'bg-amber-500' : 'bg-orange-500') }}"
                         style="width: {{ $monthlyLimit['percent'] }}%"></div>
                </div>
            </div>
        @elseif($configured)
            <div class="mb-8 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 text-sm text-gray-600 dark:text-gray-300">
                La cuenta no tiene un límite mensual personalizado configurado en Mailgun, o la clave de API no tiene acceso a los datos de cuenta.
            </div>
        @endif

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-1">Enviados en el rango seleccionado</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                {{ $start->format('d/m/Y H:i') }} → {{ $end->format('d/m/Y H:i') }}
            </p>
            @if($sentInRange === null)
                <p class="text-gray-500 dark:text-gray-400 text-sm">Sin datos disponibles de la API de Mailgun.</p>
            @else
                <div class="text-4xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($sentInRange) }}</div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Mensajes aceptados para envío por Mailgun (evento <span class="font-mono">accepted</span>).</p>
            @endif
        </div>

        <p class="text-xs text-gray-400 dark:text-gray-500 mt-6">Los datos se cachean 5 minutos.</p>
    </div>
@endsection
