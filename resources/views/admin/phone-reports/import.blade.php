@extends('layouts.dashboard')

@section('title', 'Importar reportes de teléfonos - Misión Mascota')

@section('heading', 'Importar reportes de teléfonos')
@section('subheading', 'Cargá denuncias de números maliciosos desde un archivo CSV')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.phone-reports.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a la lista
        </a>
    </div>

    <x-dashboard.panel title="Subir archivo CSV">
        <form action="{{ route('admin.phone-reports.import') }}" method="POST" enctype="multipart/form-data"
              class="flex flex-col gap-6">
            @csrf

            <x-dashboard.field label="Archivo CSV" name="csv_file" hint="Máximo 2MB. Formato CSV separado por comas.">
                <input type="file" name="csv_file" accept=".csv,.txt"
                       @class([
                           'dui-file-input dui-file-input-bordered dui-file-input-sm w-full',
                           'dui-file-input-error' => $errors->has('csv_file'),
                       ])>
            </x-dashboard.field>

            <x-dashboard.checkbox
                name="skip_duplicates"
                label="Omitir duplicados"
                :checked="true"
                hint="Si ya existe un reporte con el mismo número normalizado y motivo, se omitirá." />

            <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
                <a href="{{ route('admin.phone-reports.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Importar</button>
            </div>
        </form>
    </x-dashboard.panel>

    <x-dashboard.panel title="Formato del archivo CSV" subtitle="El archivo debe tener estas columnas">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Columna</th>
                        <th>Requerida</th>
                        <th>Descripción</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="font-mono">phone_raw</td>
                        <td><span class="dui-badge dui-badge-success dui-badge-sm">Sí</span></td>
                        <td>Número de teléfono tal como fue reportado</td>
                    </tr>
                    <tr>
                        <td class="font-mono">reason</td>
                        <td><span class="dui-badge dui-badge-success dui-badge-sm">Sí</span></td>
                        <td>
                            Motivo:
                            @foreach ($reasons as $reason)
                                <code class="rounded bg-base-200 px-1">{{ $reason->value }}</code>@if (! $loop->last), @endif
                            @endforeach
                        </td>
                    </tr>
                    <tr>
                        <td class="font-mono">channel</td>
                        <td><span class="dui-badge dui-badge-ghost dui-badge-sm">No</span></td>
                        <td>
                            Canal:
                            @foreach ($channels as $channel)
                                <code class="rounded bg-base-200 px-1">{{ $channel->value }}</code>@if (! $loop->last), @endif
                            @endforeach
                        </td>
                    </tr>
                    <tr>
                        <td class="font-mono">description</td>
                        <td><span class="dui-badge dui-badge-success dui-badge-sm">Sí</span></td>
                        <td>Descripción del reporte</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            <p class="mb-2 text-sm font-medium">Ejemplo</p>
            <pre class="overflow-x-auto rounded-lg border border-base-300 bg-base-200 p-4 text-xs">phone_raw,reason,channel,description
+54 9 11 1234-5678,scam,whatsapp,"Dice tener una mascota perdida para estafar"
2996123456,phishing,voice_call,"Intenta obtener código de verificación de WhatsApp"</pre>
        </div>
    </x-dashboard.panel>
@endsection
