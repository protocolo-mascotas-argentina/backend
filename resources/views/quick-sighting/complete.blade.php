<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#10b981">
    <title>Seguimiento de avistamiento - Mision Mascota</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style @cspNonce>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, sans-serif;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 1.5rem;
        }

        .card {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .success-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            animation: bounce 1s ease-in-out;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        .main-photo {
            width: 100%;
            max-height: 400px;
            object-fit: contain;
            border-radius: 0.75rem;
            margin: 1.5rem 0;
            background: #f3f4f6;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .detail-label {
            font-weight: 600;
            color: #6b7280;
        }

        .detail-value {
            color: #111827;
            font-weight: 500;
        }

        .cta-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .whatsapp-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            background: #25D366;
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 0.75rem;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.125rem;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(37, 211, 102, 0.3);
        }

        .whatsapp-btn:hover {
            background: #128C7E;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(37, 211, 102, 0.4);
        }

        .donate-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            background: #10b981;
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 0.75rem;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.125rem;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .donate-btn:hover {
            background: #059669;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        }

        .cta-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 0.5rem;
        }

        .cta-text {
            color: #6b7280;
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 1rem;
        }

        .tracking-code {
            background: #f3f4f6;
            padding: 1rem;
            border-radius: 0.5rem;
            margin: 1.5rem 0;
            font-family: monospace;
            font-size: 0.875rem;
            color: #6b7280;
            text-align: center;
        }

        .tracking-number {
            font-weight: 700;
            color: #4f46e5;
            font-size: 1rem;
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.8); opacity: 1; }
            100% { transform: scale(1.4); opacity: 0; }
        }

        .pulse-dot {
            position: relative;
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .pulse-dot::before {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            animation: pulse-ring 1.5s ease-out infinite;
        }

        .pulse-dot.processing {
            background: #f59e0b;
        }

        .pulse-dot.processing::before {
            border: 2px solid #f59e0b;
        }

        .pulse-dot.ready {
            background: #10b981;
        }

        .pulse-dot.ready::before {
            border: 2px solid #10b981;
        }

        /* Match card - larger layout */
        .match-card {
            display: flex;
            flex-direction: column;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s;
            overflow: hidden;
            position: relative;
            background: white;
            user-select: none;
            touch-action: pan-y;
        }

        .match-card:hover {
            border-color: #a78bfa;
            box-shadow: 0 4px 12px rgba(167, 139, 250, 0.15);
        }

        .match-card-image {
            width: 100%;
            height: 240px;
            object-fit: cover;
            background: #f3f4f6;
        }

        .match-card-body {
            padding: 1rem;
        }

        .match-score {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 700;
        }

        .score-high {
            background: #dcfce7;
            color: #166534;
        }

        .score-medium {
            background: #fef9c3;
            color: #854d0e;
        }

        .score-low {
            background: #f3f4f6;
            color: #4b5563;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in-up {
            animation: fadeInUp 0.4s ease-out forwards;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .spinner {
            width: 20px;
            height: 20px;
            border: 2px solid #e5e7eb;
            border-top-color: #6366f1;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            display: inline-block;
        }

        /* Swipe styles */
        .swipe-container {
            position: relative;
            overflow: hidden;
        }

        .swipe-indicator {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 700;
            font-size: 1rem;
            pointer-events: none;
            z-index: 10;
        }

        .swipe-indicator-keep {
            right: 0.75rem;
            background: rgba(220, 252, 231, 0.95);
            color: #166534;
            border: 2px solid #16a34a;
        }

        .swipe-indicator-discard {
            left: 0.75rem;
            background: rgba(254, 226, 226, 0.95);
            color: #991b1b;
            border: 2px solid #dc2626;
        }

        /* Desktop action buttons */
        .card-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.75rem;
        }

        .btn-keep {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            padding: 0.5rem 0.75rem;
            background: #dcfce7;
            border: 1px solid #16a34a;
            border-radius: 0.5rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #166534;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-keep:hover {
            background: #bbf7d0;
        }

        .btn-discard {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            padding: 0.5rem 0.75rem;
            background: #fee2e2;
            border: 1px solid #dc2626;
            border-radius: 0.5rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #991b1b;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-discard:hover {
            background: #fecaca;
        }

        .match-card-pinned {
            border-color: #16a34a;
            box-shadow: 0 0 0 2px #16a34a;
        }

        .match-card-discarded {
            opacity: 0.35;
            border-color: #e5e7eb;
        }

        .pinned-badge {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: #16a34a;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            font-weight: 700;
            z-index: 5;
        }

        .discarded-badge {
            position: absolute;
            top: 0.5rem;
            left: 0.5rem;
            background: #dc2626;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            font-weight: 700;
            z-index: 5;
        }

        /* Important advice banner */
        .advice-banner {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border: 2px solid #f59e0b;
            border-radius: 0.75rem;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .advice-banner-title {
            font-weight: 800;
            color: #92400e;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .advice-banner-text {
            color: #78350f;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .btn-show-more {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            padding: 0.75rem;
            background: #f5f3ff;
            border: 1px solid #c4b5fd;
            border-radius: 0.75rem;
            font-weight: 600;
            font-size: 0.95rem;
            color: #6d28d9;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 0.75rem;
        }

        .btn-show-more:hover {
            background: #ede9fe;
        }

        .btn-undo {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.5rem;
            background: transparent;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            color: #6b7280;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-undo:hover {
            background: #f3f4f6;
        }
    </style>
</head>
<body>
    <div class="container" x-data="followup()" x-init="startPolling()">

        <!-- Important advice: Don't walk away -->
        <div class="advice-banner">
            <div class="advice-banner-title">No te vayas todavia</div>
            <div class="advice-banner-text">
                Vamos a intentar verificar si esta mascota esta siendo buscada por su familia, asi podes contactarlos de inmediato.
            </div>
        </div>

        <!-- Success Message -->
        <div class="card">
            <div class="success-icon">💚</div>
            <h1 style="font-size: 2rem; font-weight: 800; color: #111827; margin: 0 0 0.5rem 0;">¡Gracias por ayudar!</h1>
            <p style="color: #6b7280; font-size: 1.125rem; margin: 0;">Ya recibimos tu reporte de avistamiento</p>
        </div>

        <!-- Photo & Details -->
        <div class="card">
            @php
                $payload = json_decode($formSubmission->payload, true);
            @endphp

            @if(count($photos ?? []) > 0)
                <img src="{{ $photos[0] }}" alt="Mascota avistada" class="main-photo">
            @else
                <div class="main-photo" style="display: flex; align-items: center; justify-content: center; background: #f3f4f6;">
                    <span style="font-size: 3rem;">📸</span>
                </div>
            @endif

            <div style="margin-top: 1.5rem; text-align: left;">
                <h2 style="font-size: 1.25rem; font-weight: 700; color: #111827; margin-bottom: 1rem;">Detalles del reporte</h2>

                <div class="detail-row">
                    <span class="detail-label">Tipo de mascota:</span>
                    <span class="detail-value">
                        @if(isset($payload['pet_species']))
                            @switch($payload['pet_species'])
                                @case('DOG') 🐕 Perro @break
                                @case('CAT') 🐈 Gato @break
                                @default Otro @break
                            @endswitch
                        @else
                            No especificado
                        @endif
                    </span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Sexo:</span>
                    <span class="detail-value">
                        @if(isset($payload['pet_gender']))
                            @switch($payload['pet_gender'])
                                @case('M') Macho @break
                                @case('F') Hembra @break
                                @default No estoy seguro/a @break
                            @endswitch
                        @else
                            No especificado
                        @endif
                    </span>
                </div>

                @if(isset($payload['description']))
                <div class="detail-row" style="border-bottom: none; flex-direction: column; align-items: start;">
                    <span class="detail-label">Descripción:</span>
                    <span class="detail-value" style="margin-top: 0.5rem; white-space: pre-wrap;">{{ $payload['description'] }}</span>
                </div>
                @endif

                @if(isset($payload['gps_latitude']) && isset($payload['gps_longitude']))
                <div class="detail-row" style="flex-direction: column; align-items: start;">
                    <span class="detail-label">Ubicación:</span>
                    <span class="detail-value" style="margin-top: 0.5rem;">
                        📍 {{ round($payload['gps_latitude'], 6) }}, {{ round($payload['gps_longitude'], 6) }}
                    </span>
                    <a href="https://www.google.com/maps?q={{ $payload['gps_latitude'] }},{{ $payload['gps_longitude'] }}"
                       target="_blank"
                       style="color: #4f46e5; font-size: 0.875rem; margin-top: 0.5rem; text-decoration: none;">
                        Ver en Google Maps →
                    </a>
                </div>
                @endif

                @if(isset($payload['manual_location']))
                <div class="detail-row" style="border-bottom: none; flex-direction: column; align-items: start;">
                    <span class="detail-label">Ubicación (descripción):</span>
                    <span class="detail-value" style="margin-top: 0.5rem; white-space: pre-wrap;">{{ $payload['manual_location'] }}</span>
                </div>
                @endif
            </div>

            <div class="tracking-code">
                <div style="margin-bottom: 0.25rem;">Código de seguimiento:</div>
                <div class="tracking-number">{{ $formSubmission->event_id }}</div>
            </div>
        </div>

        <!-- Live Followup Section -->
        <div class="card" style="text-align: left;">
            <h2 style="font-size: 1.25rem; font-weight: 700; color: #111827; margin: 0 0 1.5rem 0; text-align: center;">
                Seguimiento en vivo
            </h2>

            <!-- Step 1: Received -->
            <div style="display: flex; align-items: flex-start; gap: 0.75rem; margin-bottom: 1.25rem;">
                <div style="flex-shrink: 0; margin-top: 2px;">
                    <svg style="width: 1.25rem; height: 1.25rem; color: #10b981;" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div>
                    <div style="font-weight: 600; color: #111827;">Reporte recibido</div>
                    <div style="font-size: 0.875rem; color: #6b7280;">Tu avistamiento fue registrado correctamente.</div>
                </div>
            </div>

            <!-- Step 2: Processing -->
            <div style="display: flex; align-items: flex-start; gap: 0.75rem; margin-bottom: 1.25rem;">
                <div style="flex-shrink: 0; margin-top: 2px;">
                    <template x-if="stage === 'processing'">
                        <span class="pulse-dot processing" style="margin-top: 4px;"></span>
                    </template>
                    <template x-if="stage !== 'processing'">
                        <svg style="width: 1.25rem; height: 1.25rem; color: #10b981;" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                        </svg>
                    </template>
                </div>
                <div>
                    <div style="font-weight: 600;" :style="stage === 'processing' ? 'color: #d97706' : 'color: #111827'">
                        <span x-text="stage === 'processing' ? 'Analizando tu reporte...' : 'Reporte analizado'"></span>
                    </div>
                    <div style="font-size: 0.875rem; color: #6b7280;">
                        <template x-if="stage === 'processing'">
                            <span>Estamos procesando las fotos y datos de tu avistamiento. Esto puede tardar unos minutos.</span>
                        </template>
                        <template x-if="stage !== 'processing'">
                            <span>Las fotos y datos fueron procesados exitosamente.</span>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Step 3: Matching -->
            <div style="display: flex; align-items: flex-start; gap: 0.75rem; margin-bottom: 1.25rem;">
                <div style="flex-shrink: 0; margin-top: 2px;">
                    <template x-if="stage === 'processing'">
                        <svg style="width: 1.25rem; height: 1.25rem; color: #d1d5db;" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm0-2a6 6 0 100-12 6 6 0 000 12z" clip-rule="evenodd" />
                        </svg>
                    </template>
                    <template x-if="stage === 'processed' && matches.length === 0 && polling">
                        <span class="pulse-dot processing" style="margin-top: 4px;"></span>
                    </template>
                    <template x-if="stage === 'processed' && (matches.length > 0 || !polling)">
                        <svg style="width: 1.25rem; height: 1.25rem; color: #10b981;" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                        </svg>
                    </template>
                </div>
                <div>
                    <div style="font-weight: 600;" :style="stage === 'processing' ? 'color: #d1d5db' : (stage === 'processed' && matches.length === 0 && polling ? 'color: #d97706' : 'color: #111827')">
                        <template x-if="stage === 'processing'">
                            <span>Buscando posibles similitudes</span>
                        </template>
                        <template x-if="stage === 'processed' && matches.length === 0 && polling">
                            <span>Buscando posibles similitudes...</span>
                        </template>
                        <template x-if="stage === 'processed' && matches.length > 0">
                            <span x-text="matches.length === 1 ? 'Se encontró 1 posible similitud' : 'Se encontraron ' + matches.length + ' posibles similitudes'"></span>
                        </template>
                        <template x-if="stage === 'processed' && matches.length === 0 && !polling">
                            <span>Búsqueda de similitudes</span>
                        </template>
                    </div>
                    <div style="font-size: 0.875rem; color: #6b7280;">
                        <template x-if="stage === 'processing'">
                            <span>Pendiente de procesamiento.</span>
                        </template>
                        <template x-if="stage === 'processed' && matches.length === 0 && polling">
                            <span>Comparando con mascotas perdidas en la zona. Esto puede tardar unos minutos.</span>
                        </template>
                        <template x-if="stage === 'processed' && matches.length > 0">
                            <span>Encontramos mascotas perdidas que podrían coincidir con tu avistamiento.</span>
                        </template>
                        <template x-if="stage === 'processed' && matches.length === 0 && !polling">
                            <span>No se encontraron posibles similitudes por ahora. Podés volver más tarde para ver si aparecen nuevas.</span>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Polling indicator -->
            <template x-if="polling">
                <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.75rem; background: #f5f3ff; border-radius: 0.5rem; margin-top: 1rem;">
                    <span class="spinner"></span>
                    <span style="font-size: 0.875rem; color: #6d28d9;">Actualizando en tiempo real...</span>
                </div>
            </template>

            <!-- Stopped polling message -->
            <template x-if="!polling">
                <div style="text-align: center; margin-top: 1rem;">
                    <button @click="resumePolling()" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.625rem 1.25rem; background: #6366f1; color: white; border: none; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem; cursor: pointer; transition: all 0.2s;">
                        <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Buscar actualizaciones
                    </button>
                </div>
            </template>
        </div>

        <!-- Matches List -->
        <template x-if="matches.length > 0">
            <div class="card fade-in-up" style="text-align: left;">
                <h2 style="font-size: 1.25rem; font-weight: 700; color: #111827; margin: 0 0 0.5rem 0; text-align: center;">
                    Posibles similitudes
                </h2>
                <p style="font-size: 0.95rem; color: #4b5563; text-align: center; margin-bottom: 0.75rem; line-height: 1.5;">
                    Pensamos que alguna de estas mascotas podria corresponderse con tu reporte de avistaje
                </p>
                <p style="font-size: 0.8125rem; color: #9ca3af; text-align: center; margin-bottom: 1.25rem;">
                    En el celular, desliza a la derecha para guardar o a la izquierda para descartar
                </p>

                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <template x-for="match in visibleMatches" :key="match.id">
                        <div class="swipe-container" :class="{ 'match-card-pinned': getChoice(match.id) === 'keep', 'match-card-discarded': getChoice(match.id) === 'discard' }" style="border-radius: 0.75rem;">
                            <div class="match-card"
                                 :class="{ 'match-card-pinned': getChoice(match.id) === 'keep', 'match-card-discarded': getChoice(match.id) === 'discard' }"
                                 @touchstart="swipeStart($event, match.id)"
                                 @touchmove="swipeMove($event, match.id)"
                                 @touchend="swipeEnd($event, match.id)"
                                 :style="swipingId === match.id ? 'transform: translateX(' + swipeX + 'px); transition: none;' : 'transform: translateX(0); transition: transform 0.3s;'"
                            >
                                <!-- Swipe indicators -->
                                <div class="swipe-indicator swipe-indicator-keep"
                                     x-show="swipingId === match.id && swipeX > 30"
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0"
                                     x-transition:enter-end="opacity-100"
                                     :style="swipingId === match.id && swipeX > 30 ? 'opacity: ' + Math.min(1, (swipeX - 30) / 50) : 'opacity: 0'">
                                    Guardar
                                </div>
                                <div class="swipe-indicator swipe-indicator-discard"
                                     x-show="swipingId === match.id && swipeX < -30"
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0"
                                     x-transition:enter-end="opacity-100"
                                     :style="swipingId === match.id && swipeX < -30 ? 'opacity: ' + Math.min(1, (-swipeX - 30) / 50) : 'opacity: 0'">
                                    Descartar
                                </div>

                                <!-- Pinned/Discarded badges -->
                                <template x-if="getChoice(match.id) === 'keep'">
                                    <div class="pinned-badge">Guardado</div>
                                </template>
                                <template x-if="getChoice(match.id) === 'discard'">
                                    <div class="discarded-badge">Descartado</div>
                                </template>

                                <!-- Large image -->
                                <a :href="match.url" style="display: block;">
                                    <img :src="match.picture || match.thumbnail || 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI2NCIgaGVpZ2h0PSI2NCIgdmlld0JveD0iMCAwIDY0IDY0Ij48cmVjdCB3aWR0aD0iNjQiIGhlaWdodD0iNjQiIGZpbGw9IiNlNWU3ZWIiLz48dGV4dCB4PSIzMiIgeT0iMzYiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZpbGw9IiM5Y2EzYWYiIGZvbnQtc2l6ZT0iMjQiPvCfkb7wn5GePy88L3RleHQ+PC9zdmc+'" :alt="match.pet_name" class="match-card-image">
                                </a>

                                <!-- Details -->
                                <div class="match-card-body">
                                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <a :href="match.url" style="font-weight: 700; font-size: 1.125rem; color: #111827; text-decoration: none;" x-text="match.pet_name"></a>
                                            <span x-show="match.mmn" style="font-size: 0.75rem; font-weight: 600; color: #6d28d9; background: #f5f3ff; padding: 0.125rem 0.375rem; border-radius: 0.25rem;" x-text="'MMN ' + match.mmn"></span>
                                        </div>
                                        <span class="match-score"
                                              :class="match.match >= {{ config('biz.match-treshold', 70) }} ? 'score-high' : (match.match >= 60 ? 'score-medium' : 'score-low')"
                                              x-text="match.match + '% similitud'"></span>
                                    </div>
                                    <div style="font-size: 0.875rem; color: #6b7280; margin-bottom: 0.25rem;" x-show="match.lost_at">
                                        <span x-text="'Perdido el ' + match.lost_at"></span>
                                    </div>
                                    <div style="font-size: 0.875rem; color: #6b7280;" x-show="match.location">
                                        <span x-text="'📍 ' + match.location"></span>
                                        <span x-show="match.distance" x-text="' (' + match.distance + ' km)'"></span>
                                    </div>
                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 0.75rem;">
                                        <a :href="match.url" style="display: inline-flex; align-items: center; gap: 0.25rem; color: #6366f1; font-weight: 600; font-size: 0.875rem; text-decoration: none;">
                                            Ver detalle
                                            <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </a>
                                        <template x-if="getChoice(match.id)">
                                            <button class="btn-undo" @click.prevent="clearChoice(match.id)">
                                                <svg style="width: 0.75rem; height: 0.75rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 010 10H9" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10l4-4m-4 4l4 4" />
                                                </svg>
                                                Deshacer
                                            </button>
                                        </template>
                                    </div>

                                    <!-- Desktop action buttons -->
                                    <template x-if="!getChoice(match.id)">
                                        <div class="card-actions">
                                            <button class="btn-keep" @click.prevent="setChoice(match.id, 'keep')">
                                                <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                Guardar
                                            </button>
                                            <button class="btn-discard" @click.prevent="setChoice(match.id, 'discard')">
                                                <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                                Descartar
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Show more button -->
                <template x-if="matches.length > displayLimit">
                    <button class="btn-show-more" @click="displayLimit = matches.length">
                        <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                        <span x-text="'Ver ' + (matches.length - displayLimit) + ' similitudes más'"></span>
                    </button>
                </template>

                <!-- Load all from server -->
                <template x-if="totalCount > matches.length">
                    <button class="btn-show-more" @click="loadAllMatches()" :disabled="loadingMore" style="margin-top: 0.5rem;">
                        <template x-if="!loadingMore">
                            <span x-text="'Cargar todas (' + totalCount + ' en total)'"></span>
                        </template>
                        <template x-if="loadingMore">
                            <span>Cargando...</span>
                        </template>
                    </button>
                </template>
            </div>
        </template>

        <!-- Post-results advice: Don't walk away -->
        <template x-if="stage === 'processed' && matches.length > 0">
            <div class="advice-banner fade-in-up">
                <div class="advice-banner-title">Importante: No te vayas todavia</div>
                <div class="advice-banner-text">
                    Si reconoces alguna de estas mascotas como la que avistaste, podes contactar a su familia de inmediato haciendo click en "Ver detalle". Tu ayuda puede reunirlos hoy mismo.
                </div>
            </div>
        </template>

        <!-- Bookmark reminder -->
        <div class="cta-card">
            <h3 class="cta-title">🔖 Guardá esta página</h3>
            <p class="cta-text">Podés volver en cualquier momento para ver si aparecen nuevas coincidencias con tu avistamiento. Las comparaciones se actualizan periódicamente.</p>
            <button @click="copyPageUrl()" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; width: 100%; padding: 0.75rem; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 0.75rem; font-weight: 600; font-size: 0.95rem; color: #374151; cursor: pointer; transition: all 0.2s;" id="copy-url-btn">
                <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" />
                </svg>
                Copiar enlace de seguimiento
            </button>
        </div>

        <!-- WhatsApp Channel CTA -->
        @if(config('biz.whatsapp_channel.enabled'))
        <div class="cta-card">
            <h3 class="cta-title">📢 Seguí las novedades</h3>
            <p class="cta-text">Unite a nuestro canal de WhatsApp para estar al tanto de mascotas encontradas y avistadas en tu zona.</p>
            <a href="{{ config('biz.whatsapp_channel.url') }}" target="_blank" class="whatsapp-btn">
                <svg style="width: 1.5rem; height: 1.5rem;" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                </svg>
                Unirme al Canal
            </a>
        </div>
        @endif

        <!-- Donations CTA -->
        <div class="cta-card">
            <h3 class="cta-title">💙 Ayudanos a seguir reuniendo familias</h3>
            <p class="cta-text">Con tu aporte, podemos mantener esta plataforma funcionando y ayudar a más mascotas a volver a casa. Cada donación hace la diferencia.</p>
            <a href="{{ config('donations.url') }}" target="_blank" class="donate-btn">
                <svg style="width: 1.5rem; height: 1.5rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                </svg>
                Hacer una Donación
            </a>
        </div>

        <!-- Footer -->
        <div style="text-align: center; color: white; opacity: 0.9; font-size: 0.875rem; margin-top: 2rem; padding-bottom: 2rem;">
            <p>Gracias por ser parte de Misión Mascota 🐾</p>
            <p style="margin-top: 0.5rem;">Juntos hacemos la diferencia</p>
        </div>
    </div>

    <script @cspNonce>
        function followup() {
            const storageKey = 'qs_choices_{{ $formSubmission->event_id }}';

            return {
                stage: 'processing',
                matches: [],
                totalCount: 0,
                polling: true,
                pollCount: 0,
                maxPolls: 40,
                intervalId: null,
                token: '{{ $formSubmission->event_id }}',
                displayLimit: 5,
                loadingMore: false,
                choices: JSON.parse(localStorage.getItem(storageKey) || '{}'),

                // Swipe state
                swipingId: null,
                swipeStartX: 0,
                swipeX: 0,

                get visibleMatches() {
                    const limited = this.matches.slice(0, this.displayLimit);
                    return limited.slice().sort((a, b) => {
                        const aDiscarded = this.choices[a.id] === 'discard' ? 1 : 0;
                        const bDiscarded = this.choices[b.id] === 'discard' ? 1 : 0;
                        return aDiscarded - bDiscarded;
                    });
                },

                getChoice(matchId) {
                    return this.choices[matchId] || null;
                },

                setChoice(matchId, choice) {
                    this.choices[matchId] = choice;
                    localStorage.setItem(storageKey, JSON.stringify(this.choices));
                },

                clearChoice(matchId) {
                    delete this.choices[matchId];
                    localStorage.setItem(storageKey, JSON.stringify(this.choices));
                },

                // Touch swipe handlers
                swipeStart(e, matchId) {
                    if (this.getChoice(matchId)) return;
                    this.swipingId = matchId;
                    this.swipeStartX = e.touches[0].clientX;
                    this.swipeX = 0;
                },

                swipeMove(e, matchId) {
                    if (this.swipingId !== matchId) return;
                    this.swipeX = e.touches[0].clientX - this.swipeStartX;
                },

                swipeEnd(e, matchId) {
                    if (this.swipingId !== matchId) return;
                    const threshold = 80;
                    if (this.swipeX > threshold) {
                        this.setChoice(matchId, 'keep');
                    } else if (this.swipeX < -threshold) {
                        this.setChoice(matchId, 'discard');
                    }
                    this.swipeX = 0;
                    this.swipingId = null;
                },

                startPolling() {
                    this.fetchStatus();
                    this.intervalId = setInterval(() => {
                        this.pollCount++;
                        if (this.pollCount >= this.maxPolls) {
                            this.stopPolling();
                            return;
                        }
                        this.fetchStatus();
                    }, 15000);
                },

                stopPolling() {
                    this.polling = false;
                    if (this.intervalId) {
                        clearInterval(this.intervalId);
                        this.intervalId = null;
                    }
                },

                resumePolling() {
                    this.pollCount = 0;
                    this.polling = true;
                    this.startPolling();
                },

                fetchStatus() {
                    fetch(`/avistaje/${this.token}/status`)
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Network error');
                            }
                            return response.json();
                        })
                        .then(data => {
                            this.stage = data.stage;
                            if (data.matches && data.matches.length > 0) {
                                this.matches = data.matches;
                            }
                            if (data.total_count !== undefined) {
                                this.totalCount = data.total_count;
                            }

                            if (this.stage === 'processed' && this.matches.length > 0 && this.pollCount > 5) {
                                this.stopPolling();
                            }
                        })
                        .catch(error => {
                            console.error('Followup fetch error:', error);
                        });
                },

                loadAllMatches() {
                    this.loadingMore = true;
                    fetch(`/avistaje/${this.token}/status?all=1`)
                        .then(r => r.json())
                        .then(data => {
                            if (data.matches && data.matches.length > 0) {
                                this.matches = data.matches;
                                this.totalCount = data.matches.length;
                            }
                            this.displayLimit = this.matches.length;
                            this.loadingMore = false;
                        })
                        .catch(() => {
                            this.loadingMore = false;
                        });
                }
            };
        }

        function copyPageUrl() {
            navigator.clipboard.writeText(window.location.href).then(() => {
                const btn = document.getElementById('copy-url-btn');
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<svg style="width: 1.25rem; height: 1.25rem; color: #10b981;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Enlace copiado';
                btn.style.borderColor = '#10b981';
                btn.style.color = '#10b981';
                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.style.borderColor = '#d1d5db';
                    btn.style.color = '#374151';
                }, 2500);
            });
        }
    </script>
</body>
</html>
