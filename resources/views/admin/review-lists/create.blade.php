@extends('layouts.dashboard')

@section('title', 'Nueva lista de revisión - Misión Mascota')

@section('content')
    <div>
        <a href="{{ route('admin.review-lists.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Listas de revisión</a>
    </div>

    @include('admin._flash')

    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-bold">Nueva lista de revisión</h1>
        <p class="text-base-content/70">
            Si la armás para una mascota en particular, poné su referencia: te vamos a sugerir sus pares.
        </p>
    </div>

    <x-dashboard.panel>
        <form method="POST" action="{{ route('admin.review-lists.store') }}" class="flex flex-col gap-4">
            @csrf

            <x-dashboard.field label="Título" name="title" required>
                <input type="text" name="title" value="{{ old('title', $defaultTitle) }}" maxlength="160" required
                       placeholder="Lista de similitudes para Firulais" class="dui-input dui-input-bordered w-full">
            </x-dashboard.field>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-dashboard.field label="Mascota de la lista (opcional)" name="focus_pet" hint="Ej.: MMN 123">
                    <input type="text" name="focus_pet" value="{{ old('focus_pet', $focusPet) }}" maxlength="20"
                           placeholder="MMN 123" class="dui-input dui-input-bordered w-full">
                </x-dashboard.field>

                <x-dashboard.field label="Días de vigencia" name="expiry_days" :hint="'Como mucho '.$maxExpiryDays.' días. Después se borra.'">
                    <input type="number" name="expiry_days" value="{{ old('expiry_days', $defaultExpiryDays) }}" min="1" max="{{ $maxExpiryDays }}"
                           class="dui-input dui-input-bordered w-full">
                </x-dashboard.field>
            </div>

            <x-dashboard.field label="Pares" name="pairs" hint="Uno por línea: MMS 12, MMA 40 o MMN 123 + MMN 345.">
                <textarea name="pairs" rows="4" class="dui-textarea dui-textarea-bordered w-full font-mono"
                          placeholder="MMS 12&#10;MMA 40&#10;MMN 123 + MMN 345">{{ old('pairs', $pairs) }}</textarea>
            </x-dashboard.field>

            <x-dashboard.field label="Mensaje para las familias (opcional)" name="public_note" hint="Aparece en el correo y en la página.">
                <textarea name="public_note" rows="3" maxlength="2000" class="dui-textarea dui-textarea-bordered w-full">{{ old('public_note') }}</textarea>
            </x-dashboard.field>

            <x-dashboard.field label="Nota interna (opcional)" name="internal_note" hint="Sólo la ve el equipo.">
                <textarea name="internal_note" rows="2" maxlength="2000" class="dui-textarea dui-textarea-bordered w-full">{{ old('internal_note') }}</textarea>
            </x-dashboard.field>

            <div class="flex gap-2">
                <button type="submit" class="dui-btn dui-btn-primary">Crear lista</button>
                <a href="{{ route('admin.review-lists.index') }}" class="dui-btn dui-btn-ghost">Cancelar</a>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
