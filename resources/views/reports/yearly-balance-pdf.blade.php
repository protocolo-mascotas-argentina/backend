<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Reporte Anual {{ $year }} - Misión Mascota</title>
    <style @cspNonce>
        * {
            margin: 0;
            padding: 0;
        }

        @page {
            margin: 2cm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #333;
        }

        .container {
            padding: 10px;
        }

        .header {
            text-align: center;
            padding: 20px 0;
            border-bottom: 3px solid #4f46e5;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 24px;
            color: #4f46e5;
            margin-bottom: 8px;
        }

        .header .subtitle {
            font-size: 14px;
            color: #666;
        }

        .header .date {
            font-size: 10px;
            color: #999;
            margin-top: 8px;
        }

        .section {
            margin-bottom: 40px;
            page-break-inside: avoid;
        }

        .section-title {
            font-size: 16px;
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e5e7eb;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .insight-box {
            background: #f3f4f6;
            padding: 12px;
            margin-bottom: 15px;
            border-left: 4px solid #6366f1;
            color: #4b5563;
            line-height: 1.6;
            font-size: 10px;
        }

        .stats-table {
            width: 100%;
            margin-bottom: 20px;
        }

        .stats-table td {
            width: 50%;
            padding: 5px;
            vertical-align: top;
        }

        .stat-card {
            background: #f3f4f6;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid #667eea;
        }

        .stat-card.red {
            border-left-color: #ef4444;
        }

        .stat-card.green {
            border-left-color: #10b981;
        }

        .stat-card.pink {
            border-left-color: #ec4899;
        }

        .stat-card.blue {
            border-left-color: #3b82f6;
        }

        .stat-card.yellow {
            border-left-color: #f59e0b;
        }

        .stat-card.purple {
            border-left-color: #8b5cf6;
        }

        .stat-card.cyan {
            border-left-color: #06b6d4;
        }

        .stat-label {
            font-size: 9px;
            color: #666;
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 20px;
            font-weight: bold;
            color: #333;
        }

        .stat-subvalue {
            font-size: 8px;
            color: #666;
            margin-top: 5px;
        }

        .placeholder {
            color: #9ca3af;
            font-style: italic;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        table.data-table thead {
            background: #4f46e5;
            color: white;
        }

        table.data-table th,
        table.data-table td {
            padding: 10px;
            text-align: left;
            border: 1px solid #e5e7eb;
        }

        table.data-table tbody tr:nth-child(even) {
            background: #f9fafb;
        }

        .highlights-list {
            background: #f9fafb;
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
        }

        .highlight-item {
            padding: 10px;
            margin-bottom: 8px;
            background: white;
            border-radius: 4px;
            border-left: 3px solid #4f46e5;
            font-size: 11px;
            color: #374151;
            line-height: 1.5;
        }

        .sponsors-section {
            margin-top: 20px;
        }

        .footer {
            text-align: center;
            padding: 20px 0;
            border-top: 2px solid #e5e7eb;
            margin-top: 30px;
            color: #666;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <img src="{{ public_path('img/logo/misionmascota-logo-horizontal.png') }}" alt="Misión Mascota" style="max-width: 250px; margin-bottom: 15px;">
            <h1>Reporte Anual {{ $year }}</h1>
            <div class="subtitle">Misión Mascota - Reuniendo Familias</div>
            <div class="date">Generado el {{ now()->format('d/m/Y H:i') }}</div>
        </div>

        <!-- PROYECTO -->
        <div class="section">
            <div class="section-title">PROYECTO</div>

            @if(!empty($data['insights']['proyecto']))
            <div class="insight-box">
                {{ $data['insights']['proyecto'] }}
            </div>
            @endif

            <table class="stats-table">
                <tr>
                    <td>
                        <div class="stat-card">
                            <div class="stat-label">Días Funcionando</div>
                            <div class="stat-value">{{ number_format($data['proyecto']['dias_funcionando']) }}</div>
                            <div class="stat-subvalue">Desde {{ $data['proyecto']['fecha_inicio'] }}</div>
                        </div>
                    </td>
                    <td>
                        <div class="stat-card pink">
                            <div class="stat-label">Testimonios Recibidos</div>
                            <div class="stat-value">{{ number_format($data['proyecto']['testimonios']) }}</div>
                            <div class="stat-subvalue">En {{ $year }}</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- COMUNIDAD -->
        <div class="section">
            <div class="section-title">COMUNIDAD</div>

            @if(!empty($data['insights']['comunidad']))
            <div class="insight-box">
                {{ $data['insights']['comunidad'] }}
            </div>
            @endif

            <table class="stats-table">
                <tr>
                    <td>
                        <div class="stat-card green">
                            <div class="stat-label">Total de Usuarios</div>
                            <div class="stat-value">{{ number_format($data['comunidad']['total_usuarios']) }}</div>
                        </div>
                    </td>
                    <td>
                        <div class="stat-card blue">
                            <div class="stat-label">Nuevos en {{ $year }}</div>
                            <div class="stat-value">{{ number_format($data['comunidad']['nuevos_usuarios']) }}</div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="stat-card yellow">
                            <div class="stat-label">Usuarios Activos</div>
                            <div class="stat-value">{{ number_format($data['comunidad']['usuarios_activos']) }}</div>
                        </div>
                    </td>
                    <td>
                        <div class="stat-card purple">
                            <div class="stat-label">Perfiles Completos</div>
                            <div class="stat-value">{{ number_format($data['comunidad']['perfiles_completos']) }}</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- PUBLICACIONES -->
        <div class="section">
            <div class="section-title">PUBLICACIONES</div>

            @if(!empty($data['insights']['publicaciones']))
            <div class="insight-box">
                {{ $data['insights']['publicaciones'] }}
            </div>
            @endif

            <table class="stats-table">
                <tr>
                    <td>
                        <div class="stat-card red">
                            <div class="stat-label">Perdidas</div>
                            <div class="stat-value">{{ number_format($data['publicaciones']['perdidas']) }}</div>
                            <div class="stat-subvalue">Mascotas perdidas</div>
                        </div>
                    </td>
                    <td>
                        <div class="stat-card green">
                            <div class="stat-label">Encontradas</div>
                            <div class="stat-value">{{ number_format($data['publicaciones']['encontradas']) }}</div>
                            <div class="stat-subvalue">Mascotas encontradas</div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="stat-card pink">
                            <div class="stat-label">Reencuentros</div>
                            <div class="stat-value">{{ number_format($data['publicaciones']['reencuentros']) }}</div>
                            <div class="stat-subvalue">Familias reunidas</div>
                        </div>
                    </td>
                    <td>
                        <div class="stat-card blue">
                            <div class="stat-label">Avistajes</div>
                            <div class="stat-value">{{ number_format($data['publicaciones']['avistajes_rapidos']) }}</div>
                            <div class="stat-subvalue">Avistajes rápidos</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- MONTHLY DATA -->
        <div class="section" style="page-break-before: always;">
            <div class="section-title">📊 Evolución Mensual</div>

            <!-- Monthly Reporting Table -->
            <div style="margin-bottom: 20px;">
                <div style="font-size: 12px; font-weight: bold; margin-bottom: 10px;">Reportes por Mes</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mes</th>
                            <th>Perdidas</th>
                            <th>Encontradas</th>
                            <th>Avistadas</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['monthly']['months'] as $index => $month)
                        <tr>
                            <td><strong>{{ $month }}</strong></td>
                            <td style="color: #ef4444;">{{ $data['monthly']['lost'][$index] }}</td>
                            <td style="color: #10b981;">{{ $data['monthly']['found'][$index] }}</td>
                            <td style="color: #3b82f6;">{{ $data['monthly']['seen'][$index] }}</td>
                            <td><strong>{{ $data['monthly']['lost'][$index] + $data['monthly']['found'][$index] + $data['monthly']['seen'][$index] }}</strong></td>
                        </tr>
                        @endforeach
                        <tr style="background: #e5e7eb; font-weight: bold;">
                            <td>TOTAL</td>
                            <td style="color: #ef4444;">{{ $data['monthly']['total_lost'] }}</td>
                            <td style="color: #10b981;">{{ $data['monthly']['total_found'] }}</td>
                            <td style="color: #3b82f6;">{{ $data['monthly']['total_seen'] }}</td>
                            <td>{{ $data['monthly']['grand_total'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Monthly Reunited Table -->
            <div style="margin-top: 20px;">
                <div style="font-size: 12px; font-weight: bold; margin-bottom: 10px;">Reencuentros por Mes</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mes</th>
                            <th>Perros 🐶</th>
                            <th>Gatos 🐱</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['monthly']['months'] as $index => $month)
                        @if(($data['monthly']['reunited_dogs'][$index] + $data['monthly']['reunited_cats'][$index]) > 0)
                        <tr>
                            <td><strong>{{ $month }}</strong></td>
                            <td style="color: #3b82f6;">{{ $data['monthly']['reunited_dogs'][$index] }}</td>
                            <td style="color: #8b5cf6;">{{ $data['monthly']['reunited_cats'][$index] }}</td>
                            <td><strong>{{ $data['monthly']['reunited_dogs'][$index] + $data['monthly']['reunited_cats'][$index] }}</strong></td>
                        </tr>
                        @endif
                        @endforeach
                        <tr style="background: #e5e7eb; font-weight: bold;">
                            <td>TOTAL</td>
                            <td style="color: #3b82f6;">{{ $data['monthly']['total_reunited_dogs'] }}</td>
                            <td style="color: #8b5cf6;">{{ $data['monthly']['total_reunited_cats'] }}</td>
                            <td>{{ $data['monthly']['total_reunited'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- GEOGRAFÍA -->
        @if(!empty($data['geografia']['top_provincias']))
        <div class="section">
            <div class="section-title">GEOGRAFÍA</div>

            @if(!empty($data['insights']['geografia']))
            <div class="insight-box">
                {{ $data['insights']['geografia'] }}
            </div>
            @endif

            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Provincia</th>
                        <th>Publicaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($data['geografia']['top_provincias'] as $index => $provincia)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $provincia['province'] ?? 'N/D' }}</td>
                        <td><strong>{{ $provincia['count'] }}</strong></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <!-- MASCOTAS -->
        <div class="section">
            <div class="section-title">MASCOTAS</div>

            @if(!empty($data['insights']['mascotas']))
            <div class="insight-box">
                {{ $data['insights']['mascotas'] }}
            </div>
            @endif

            <table class="stats-table">
                <tr>
                    <td>
                        <div class="stat-card blue">
                            <div class="stat-label">Total de Perros</div>
                            <div class="stat-value">{{ number_format($data['mascotas']['total_perros']) }}</div>
                            <div class="stat-subvalue">Publicaciones de perros</div>
                        </div>
                    </td>
                    <td>
                        <div class="stat-card purple">
                            <div class="stat-label">Total de Gatos</div>
                            <div class="stat-value">{{ number_format($data['mascotas']['total_gatos']) }}</div>
                            <div class="stat-subvalue">Publicaciones de gatos</div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="stat-card blue">
                            <div class="stat-label">Machos</div>
                            <div class="stat-value">{{ number_format($data['mascotas']['genero_macho']) }}</div>
                            <div class="stat-subvalue">{{ $data['mascotas']['genero_macho_porcentaje'] }}% del total</div>
                        </div>
                    </td>
                    <td>
                        <div class="stat-card purple">
                            <div class="stat-label">Hembras</div>
                            <div class="stat-value">{{ number_format($data['mascotas']['genero_hembra']) }}</div>
                            <div class="stat-subvalue">{{ $data['mascotas']['genero_hembra_porcentaje'] }}% del total</div>
                        </div>
                    </td>
                </tr>
                @if($data['mascotas']['genero_indeterminado'] > 0)
                <tr>
                    <td colspan="2">
                        <div class="stat-card">
                            <div class="stat-label">Indeterminado</div>
                            <div class="stat-value">{{ number_format($data['mascotas']['genero_indeterminado']) }}</div>
                            <div class="stat-subvalue">{{ $data['mascotas']['genero_indeterminado_porcentaje'] }}% del total</div>
                        </div>
                    </td>
                </tr>
                @endif
                @if($data['mascotas']['tiempo_promedio_reporte_perdidas'] !== null || $data['mascotas']['tiempo_promedio_reporte_encontradas'] !== null)
                <tr>
                    @if($data['mascotas']['tiempo_promedio_reporte_perdidas'] !== null)
                    <td>
                        <div class="stat-card">
                            <div class="stat-label">Tiempo Promedio Reporte</div>
                            <div class="stat-value">{{ $data['mascotas']['tiempo_promedio_reporte_perdidas'] }}</div>
                            <div class="stat-subvalue">días (mascotas perdidas)</div>
                        </div>
                    </td>
                    @endif
                    @if($data['mascotas']['tiempo_promedio_reporte_encontradas'] !== null)
                    <td>
                        <div class="stat-card green">
                            <div class="stat-label">Tiempo Promedio Reporte</div>
                            <div class="stat-value">{{ $data['mascotas']['tiempo_promedio_reporte_encontradas'] }}</div>
                            <div class="stat-subvalue">días (mascotas encontradas)</div>
                        </div>
                    </td>
                    @endif
                </tr>
                @endif
            </table>
        </div>

        <!-- SOSTENIBILIDAD -->
        <div class="section">
            <div class="section-title">SOSTENIBILIDAD</div>

            @if(!empty($data['insights']['sostenibilidad']))
            <div class="insight-box">
                {{ $data['insights']['sostenibilidad'] }}
            </div>
            @endif

            <table class="stats-table">
                <tr>
                    <td>
                        <div class="stat-card yellow">
                            <div class="stat-label">Cafecitos Recibidos</div>
                            @if($data['sostenibilidad']['cafecitos_recibidos'] !== null)
                            <div class="stat-value">{{ number_format($data['sostenibilidad']['cafecitos_recibidos']) }}</div>
                            @else
                            <div class="stat-value placeholder">-</div>
                            <div class="stat-subvalue">Pendiente de implementar</div>
                            @endif
                        </div>
                    </td>
                    <td>
                        <div class="stat-card purple">
                            <div class="stat-label">Locales con Calcos</div>
                            @if($data['sostenibilidad']['locales_con_calcos'] !== null)
                            <div class="stat-value">{{ number_format($data['sostenibilidad']['locales_con_calcos']) }}</div>
                            @else
                            <div class="stat-value placeholder">-</div>
                            <div class="stat-subvalue">Pendiente de implementar</div>
                            @endif
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <div class="stat-card cyan">
                            <div class="stat-label">Sponsors</div>
                            <div class="stat-value">{{ number_format($data['sostenibilidad']['sponsors']) }}</div>
                            <div class="stat-subvalue">Anunciantes en la plataforma</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- HIGHLIGHTS DEL AÑO -->
        @if(!empty($data['insights']['year_highlights']) && count($data['insights']['year_highlights']) > 0)
        <div class="section">
            <div class="section-title">HIGHLIGHTS DEL AÑO</div>

            <div class="highlights-list">
                @foreach($data['insights']['year_highlights'] as $highlight)
                    @if(!empty($highlight))
                    <div class="highlight-item">
                        • {{ $highlight }}
                    </div>
                    @endif
                @endforeach
            </div>
        </div>
        @endif

        <!-- AGRADECIMIENTOS -->
        @if(!empty($data['insights']['agradecimientos_comment']) || (!empty($data['insights']['sponsors']) && count($data['insights']['sponsors']) > 0))
        <div class="section">
            <div class="section-title">AGRADECIMIENTOS</div>

            @if(!empty($data['insights']['agradecimientos_comment']))
            <div class="insight-box">
                {{ $data['insights']['agradecimientos_comment'] }}
            </div>
            @endif

            @if(!empty($data['insights']['sponsors']) && count($data['insights']['sponsors']) > 0)
            <div class="sponsors-section">
                <h3 style="text-align: center; margin: 20px 0; color: #666; font-size: 13px;">Agradecemos su apoyo</h3>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        @foreach($data['insights']['sponsors'] as $index => $sponsor)
                            @if(!empty($sponsor['name']))
                            <td style="text-align: center; padding: 15px; vertical-align: top; width: {{ 100 / min(3, count($data['insights']['sponsors'])) }}%;">
                                <div style="background: #f9fafb; padding: 15px; border-radius: 8px; border: 1px solid #e5e7eb;">
                                    @if(!empty($sponsor['logo']) && $sponsor['logoExists'])
                                        <div style="margin-bottom: 10px; text-align: center;">
                                            <img src="data:image/{{ pathinfo($sponsor['logo'], PATHINFO_EXTENSION) }};base64,{{ base64_encode(file_get_contents($sponsor['logoPath'])) }}" alt="{{ $sponsor['name'] }}" style="max-width: 120px; max-height: 60px;">
                                        </div>
                                    @endif
                                    <div style="font-weight: 600; color: #374151; font-size: 11px;">{{ $sponsor['name'] }}</div>
                                </div>
                            </td>
                            @if(($index + 1) % 3 === 0 && $index < count($data['insights']['sponsors']) - 1)
                            </tr><tr>
                            @endif
                            @endif
                        @endforeach
                    </tr>
                </table>
            </div>
            @endif
        </div>
        @endif

        <!-- Footer -->
        <div class="footer">
            <p><strong>Misión Mascota</strong> - Plataforma de Reunificación de Mascotas</p>
            <p>© {{ $year }} Todos los derechos reservados</p>
        </div>
    </div>
</body>
</html>
