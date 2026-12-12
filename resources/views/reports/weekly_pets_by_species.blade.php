<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parte Semanal de Mascotas Perdidas y Encontradas en Argentina</title>
    <style @cspNonce>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            margin: 20px;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }
        h1 {
            color: #2d3748;
            font-size: 28px;
            margin-bottom: 20px;
        }
        h2 {
            color: #2d3748;
            font-size: 22px;
            margin-top: 30px;
        }
        h3 {
            color: #2d3748;
            font-size: 18px;
            margin-top: 20px;
        }
        h4 {
            color: #4a5568;
            font-size: 16px;
        }
        .species {
            margin-top: 40px;
            padding: 20px;
            background: #f7fafc;
            border-radius: 8px;
        }
        .pet {
            margin-bottom: 30px;
            border-bottom: 1px solid #cbd5e0;
            padding-bottom: 20px;
        }
        .comments, .activities {
            margin-top: 10px;
            padding-left: 20px;
        }
        .comment, .activity {
            margin-bottom: 6px;
            word-wrap: break-word;
        }
        ul {
            padding-left: 30px;
        }
        li {
            margin-bottom: 8px;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            body {
                margin: 12px;
                font-size: 14px;
            }
            h1 {
                font-size: 22px;
                margin-bottom: 16px;
            }
            h2 {
                font-size: 18px;
                margin-top: 24px;
            }
            h3 {
                font-size: 16px;
                margin-top: 16px;
            }
            h4 {
                font-size: 14px;
            }
            .species {
                margin-top: 30px;
                padding: 16px;
            }
            .pet {
                margin-bottom: 20px;
                padding-bottom: 16px;
            }
            .comments, .activities {
                padding-left: 12px;
                font-size: 13px;
            }
            ul {
                padding-left: 20px;
            }
        }

        @media (max-width: 480px) {
            body {
                margin: 8px;
                font-size: 13px;
            }
            h1 {
                font-size: 18px;
                margin-bottom: 12px;
            }
            h2 {
                font-size: 16px;
                margin-top: 20px;
            }
            h3 {
                font-size: 14px;
                margin-top: 12px;
            }
            h4 {
                font-size: 13px;
            }
            .species {
                margin-top: 20px;
                padding: 12px;
            }
            .pet {
                margin-bottom: 16px;
                padding-bottom: 12px;
            }
            .comments, .activities {
                padding-left: 8px;
                font-size: 12px;
            }
            ul {
                padding-left: 16px;
            }
            li {
                margin-bottom: 6px;
            }
        }

        /* Print styles */
        @media print {
            body {
                margin: 0;
                font-size: 12pt;
            }
            .species {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <h1>📅 Parte semanal ({{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }})</h1>

    <div style="margin-bottom: 20px;">
        <h2 style="margin-bottom: 10px;">🔢 Resumen de búsquedas activas esta semana</h2>
        <ul style="font-size: 16px; line-height: 1.6;">
            <li>💚 Reencuentros: <strong>{{ $reunitedCount }}</strong></li>
            <li>🔴 Perdidos: <strong>{{ $activeLostCount }}</strong></li>
            <li>🟢 Encontrados: <strong>{{ $activeFoundCount }}</strong></li>
            <li>🔵 Avistados (últimas 2 semanas): <strong>{{ $activeSeenCount }}</strong></li>
            <li>⚡ Avistamientos Rápidos (últimas 2 semanas): <strong>{{ $quickSightseeingsCount }}</strong></li>
        </ul>
    </div>

    {{-- Reunited Pets Section (First) --}}
    @if ($reunitedCount > 0)
        @foreach ($speciesLabels as $speciesKey => $speciesLabel)
            @php
                $speciesReunited = $reunitedPetsGrouped->filter(fn($_, $key) => str_starts_with($key, "$speciesKey::"));
            @endphp
            @if ($speciesReunited->isNotEmpty())
                <div class="species" style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 2px solid #10b981;">
                    <h2>💚 {{ $speciesLabel }} - Reencuentros</h2>
                    @foreach ($speciesReunited as $key => $pets)
                        @php [$_, $state] = explode('::', $key); @endphp
                        <h4 style="margin-top: 1em;">📍 {{ $state }}</h4>
                        @foreach ($pets as $pet)
                            @include('reports.partials.pet_entry', ['pet' => $pet])
                        @endforeach
                    @endforeach
                </div>
            @endif
        @endforeach
    @endif

    @foreach ($speciesLabels as $speciesKey => $speciesLabel)
        <div class="species">
            <h2>{{ $speciesLabel }}</h2>

            {{-- Perdidos --}}
            <h3>🔴 Perdidos</h3>
            @foreach ($lostPetsGrouped->filter(fn($_, $key) => str_starts_with($key, "$speciesKey::")) as $key => $pets)
                @php [$_, $state] = explode('::', $key); @endphp
                <h4 style="margin-top: 1em;">📍 {{ $state }}</h4>
                @foreach ($pets as $pet)
                    @include('reports.partials.pet_entry', ['pet' => $pet])
                @endforeach
            @endforeach

            {{-- Encontrados --}}
            <h3>🟢 Encontrados</h3>
            @foreach ($foundPetsGrouped->filter(fn($_, $key) => str_starts_with($key, "$speciesKey::")) as $key => $pets)
                @php [$_, $state] = explode('::', $key); @endphp
                <h4 style="margin-top: 1em;">📍 {{ $state }}</h4>
                @foreach ($pets as $pet)
                    @include('reports.partials.pet_entry', ['pet' => $pet])
                @endforeach
            @endforeach

            {{-- Avistados --}}
            <h3>🔵 Avistados</h3>
            @php
                $speciesSeen = $seenPetsGrouped->filter(fn($_, $key) => str_starts_with($key, "$speciesKey::"));
            @endphp
            @if ($speciesSeen->isEmpty())
                <div style="margin: 16px 0; padding: 16px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border-left: 4px solid #f59e0b; border-radius: 8px;">
                    <p style="margin: 0; color: #92400e; font-size: 15px; line-height: 1.6;">
                        <strong>🔍 ¡Tu colaboración es fundamental!</strong><br>
                        Los avistajes son la clave para encontrar a las mascotas perdidas. Si ves una mascota extraviada o que parezca perdida,
                        reportalo inmediatamente. <strong>Entre todos podemos hacer la diferencia</strong> y ayudar a que más familias se reencuentren con sus compañeros.
                        Cada avistaje cuenta, ¡no dudes en compartir lo que veas!
                    </p>
                </div>
            @else
                @foreach ($speciesSeen as $key => $pets)
                    @php [$_, $state] = explode('::', $key); @endphp
                    <h4 style="margin-top: 1em;">📍 {{ $state }}</h4>
                    @foreach ($pets as $pet)
                        @include('reports.partials.pet_entry', ['pet' => $pet])
                    @endforeach
                @endforeach
            @endif

            {{-- Quick Sightseeings --}}
            <h3>⚡ Avistamientos Rápidos</h3>
            @php
                $speciesQuickSightseeings = $quickSightseeingsGrouped->get($speciesKey, collect());
            @endphp
            @if ($speciesQuickSightseeings->isEmpty())
                <div style="margin: 16px 0; padding: 16px; background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%); border-left: 4px solid #6366f1; border-radius: 8px;">
                    <p style="margin: 0; color: #312e81; font-size: 15px; line-height: 1.6;">
                        <strong>📱 ¿Viste una mascota?</strong><br>
                        Los avistamientos rápidos son reportes inmediatos desde el celular que ayudan a localizar mascotas perdidas.
                        Si ves una mascota que parece perdida, usa la función de avistamiento rápido en tu teléfono.
                        <strong>¡Tu reporte puede ayudar a una familia a reencontrarse con su compañero!</strong>
                    </p>
                </div>
            @else
                @foreach ($speciesQuickSightseeings as $sighting)
                    @include('reports.partials.quick_sightseeing_entry', ['sighting' => $sighting])
                @endforeach
            @endif
        </div>
    @endforeach
    <footer style="text-align: center; font-size: 12px; color: #666; margin-top: 40px;">
        Parte generado el {{ $generatedAt->format('d/m/Y H:i') }} - Versión {{ $reportVersion }}
    </footer>

</body>
</html>
