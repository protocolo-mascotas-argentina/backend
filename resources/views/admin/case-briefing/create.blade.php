@extends('layouts.dashboard')

@section('title', 'Informe de casos - Misión Mascota')

@section('content')
    @include('admin._flash')

    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-bold">Informe de casos</h1>
        <p class="text-base-content/70">
            Pegá las referencias de los casos y te armamos hojas A4 para imprimir, con unos cinco casos por hoja:
            estado, fechas, vencimiento, coincidencias, último chequeo y contacto de cada uno.
        </p>
    </div>

    <x-dashboard.panel>
        <form method="GET" action="{{ route('admin.case-briefing.show') }}" class="flex flex-col gap-4">
            <x-dashboard.field label="Casos" name="casos" required
                               :hint="'Uno por línea o separados por coma: MMN 123, MMN 456. Hasta '.$maxCases.' casos.'">
                <textarea name="casos" rows="8" maxlength="5000" required class="dui-textarea dui-textarea-bordered w-full font-mono"
                          placeholder="MMN 123&#10;MMN 456&#10;MMN 789">{{ old('casos', $cases) }}</textarea>
            </x-dashboard.field>

            <div class="flex gap-2">
                <button type="submit" class="dui-btn dui-btn-primary">Armar informe</button>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
