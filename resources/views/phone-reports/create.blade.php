@extends('layouts.landing')

@section('title', 'Reportar Teléfono Sospechoso')

@push('head')
<script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
@endpush

@section('content')
@include('landing.header')

<section class="bg-gradient-to-b from-red-50 to-white dark:from-gray-900 dark:to-gray-800 py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="text-center mb-12">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-red-100 dark:bg-red-900/30 rounded-full mb-4">
                <svg class="w-10 h-10 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <h1 class="text-4xl md:text-5xl font-extrabold text-gray-900 dark:text-gray-100 mb-4">
                Reportar Teléfono Sospechoso
            </h1>
            <p class="text-lg text-gray-600 dark:text-gray-400 max-w-2xl mx-auto leading-relaxed">
                Ayudá a proteger a la comunidad reportando números de teléfono utilizados para estafas,
                phishing o extorsión relacionados con mascotas perdidas.
            </p>
            <p class="text-medium pb-4 font-bold text-red-500 mt-4">Tu denuncia se presentará anonimizada.</p>
        </div>

        <!-- Form Card -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl overflow-hidden">
            <form method="POST" action="{{ route('phone-reports.store') }}" class="p-8 md:p-12">
                @csrf

                @include('_validation-errors')

                <!-- Section 1: Phone Number -->
                <div class="mb-10">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-6 flex items-center">
                        <span class="bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-full w-8 h-8 flex items-center justify-center mr-3 text-sm font-bold">1</span>
                        Número de Teléfono
                    </h2>
                    <div>
                        <label for="phone" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            Número a reportar <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="phone"
                            name="phone"
                            value="{{ old('phone') }}"
                            required
                            class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 dark:bg-gray-700 dark:text-gray-100 transition"
                            placeholder="Ej: 11 1234-5678"
                        />
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            Podés ingresar el número en cualquier formato (con o sin prefijo de país)
                        </p>
                    </div>
                </div>

                <!-- Section 2: Report Details -->
                <div class="mb-10">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-6 flex items-center">
                        <span class="bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-full w-8 h-8 flex items-center justify-center mr-3 text-sm font-bold">2</span>
                        Detalles del Reporte
                    </h2>
                    <div class="space-y-6">
                        <div>
                            <label for="reason" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                Motivo del reporte <span class="text-red-500">*</span>
                            </label>
                            <select
                                id="reason"
                                name="reason"
                                required
                                class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 dark:bg-gray-700 dark:text-gray-100 transition"
                            >
                                <option value="">Seleccioná un motivo...</option>
                                @foreach($reasons as $reason)
                                    <option value="{{ $reason->value }}" {{ old('reason') == $reason->value ? 'selected' : '' }}>
                                        {{ $reason->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="channel" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                Canal de contacto <span class="text-gray-500 font-normal">(opcional)</span>
                            </label>
                            <select
                                id="channel"
                                name="channel"
                                class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 dark:bg-gray-700 dark:text-gray-100 transition"
                            >
                                <option value="">Seleccioná un canal...</option>
                                @foreach($channels as $channel)
                                    <option value="{{ $channel->value }}" {{ old('channel') == $channel->value ? 'selected' : '' }}>
                                        {{ $channel->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="call_date" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                    Fecha del contacto <span class="text-gray-500 font-normal">(opcional)</span>
                                </label>
                                <input
                                    type="date"
                                    id="call_date"
                                    name="call_date"
                                    value="{{ old('call_date') }}"
                                    max="{{ date('Y-m-d') }}"
                                    class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 dark:bg-gray-700 dark:text-gray-100 transition"
                                />
                            </div>
                            <div>
                                <label for="call_time" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                    Hora aproximada <span class="text-gray-500 font-normal">(opcional)</span>
                                </label>
                                <input
                                    type="time"
                                    id="call_time"
                                    name="call_time"
                                    value="{{ old('call_time') }}"
                                    class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 dark:bg-gray-700 dark:text-gray-100 transition"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Description -->
                <div class="mb-10">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-6 flex items-center">
                        <span class="bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-full w-8 h-8 flex items-center justify-center mr-3 text-sm font-bold">3</span>
                        Descripción del Incidente
                    </h2>
                    <div>
                        <label for="description" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            Contanos qué pasó <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            id="description"
                            name="description"
                            required
                            rows="6"
                            minlength="20"
                            class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 dark:bg-gray-700 dark:text-gray-100 transition resize-none"
                            placeholder="Describí lo que ocurrió: qué te dijeron, qué te pidieron, cómo fue la conversación..."
                        >{{ old('description') }}</textarea>
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            Mínimo 20 caracteres. Incluí detalles que ayuden a identificar el modus operandi. No incluyas información personal ni datos sensibles.
                        </p>
                    </div>
                </div>

                <!-- ReCAPTCHA -->
                @include('_recaptcha')

                <!-- Submit Button -->
                @auth
                <div class="mt-10 pt-8 border-t-2 border-gray-200 dark:border-gray-700">
                    <button
                        type="submit"
                        class="w-full bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white font-bold py-4 px-8 rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 flex items-center justify-center text-lg"
                    >
                        <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        Enviar Reporte
                    </button>
                </div>
                @else
                <div class="mt-10 pt-8 border-t-2 border-gray-200 dark:border-gray-700">
                    <p class="text-medium pb-4 font-bold text-red-500">Debés iniciar sesión para denunciar números telefónicos. Tu denuncia se presentará anonimizada.</p>
                    <button
                        type="submit" disabled
                        class="w-full bg-gradient-to-r from-gray-400 to-gray-500 hover:from-gray-500 hover:to-gray-600 text-gray-300 font-bold py-4 px-8 rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 flex items-center justify-center text-lg"
                    >
                        <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        Enviar Reporte
                    </button>
                </div>
                @endauth
            </form>
        </div>

        <!-- Info Cards -->
        <div class="mt-12 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg text-center">
                <div class="text-4xl mb-3">🛡️</div>
                <h3 class="font-bold text-gray-900 dark:text-gray-100 mb-2">Protegé a otros</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">Tu reporte ayuda a alertar a la comunidad sobre estafadores</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg text-center">
                <div class="text-4xl mb-3">🔒</div>
                <h3 class="font-bold text-gray-900 dark:text-gray-100 mb-2">Información segura</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">Los reportes son confidenciales y solo se comparten de forma agregada</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg text-center">
                <div class="text-4xl mb-3">🛡️</div>
                <h3 class="font-bold text-gray-900 dark:text-gray-100 mb-2">Uso interno</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Los reportes los lee nuestro equipo para cuidar las publicaciones. No publicamos
                    ni vendemos consultas sobre un número.
                </p>
            </div>
        </div>
    </div>
</section>
@endsection
