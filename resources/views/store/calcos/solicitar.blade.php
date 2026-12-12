@extends('layouts.landing')

@section('content')

@include('landing.header')

<div class="bg-gray-50 py-12 sm:py-16 dark:bg-gray-900">
    <div class="mx-auto max-w-3xl px-6 lg:px-8">
        <a href="{{ route('store.calcos.print') }}" class="text-sm font-semibold text-sky-700 hover:underline dark:text-sky-400">← Volver a los archivos para imprenta</a>

        <p class="mt-6 font-mono text-xs uppercase tracking-[0.25em] text-sky-700 dark:text-sky-400">Pedido de acceso</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">Pedí los archivos para imprimir calcos</h1>
        <p class="mt-4 text-gray-600 dark:text-gray-300">
            Revisamos cada pedido a mano. Si lo aprobamos, vas a poder descargar el archivo original
            y las instrucciones para la imprenta durante un tiempo.
        </p>

        @if($previous)
            <p class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-100">
                Completamos el formulario con lo que nos contaste el {{ $previous->created_at->format('d/m/Y') }}. Revisalo antes de enviar.
            </p>
        @endif

        <form method="POST" action="{{ route('store.calcos.print.request.store') }}" class="mt-8 flex flex-col gap-8 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8 dark:border-gray-700 dark:bg-gray-800">
            @csrf

            @if($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200" role="alert">
                    <ul class="list-inside list-disc">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <fieldset>
                <legend class="font-semibold text-gray-900 dark:text-white">Modelos</legend>
                <div class="mt-3 flex flex-col gap-2">
                    @foreach($models as $model)
                        <label class="flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50 dark:border-gray-700 dark:has-[:checked]:bg-sky-950/40">
                            <input type="checkbox" name="models[]" value="{{ $model->id }}" @checked(in_array($model->id, old('models', $models->count() === 1 ? [$model->id] : [])))
                                   class="rounded border-gray-300 text-sky-600 focus:ring-sky-500 dark:border-gray-600 dark:bg-gray-900">
                            <span class="flex-1 text-gray-900 dark:text-gray-100">{{ $model->name }}</span>
                            <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $model->specSheet()[0]['value'] }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="font-semibold text-gray-900 dark:text-white">Localidad</span>
                    <input type="text" name="city" required maxlength="120" value="{{ old('city', $previous?->city) }}" placeholder="Ej.: Mar del Plata"
                           class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                </label>
                <label class="block">
                    <span class="font-semibold text-gray-900 dark:text-white">Provincia</span>
                    <select name="province" required class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Elegí una provincia</option>
                        @foreach($provinces as $province)
                            <option value="{{ $province }}" @selected(old('province', $previous?->province) === $province)>{{ $province }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <fieldset>
                <legend class="font-semibold text-gray-900 dark:text-white">¿Dónde las vas a pegar?</legend>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach($placements as $placement)
                        <label class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-4 py-2 text-sm has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50 dark:border-gray-700 dark:text-gray-200 dark:has-[:checked]:bg-sky-950/40">
                            <input type="checkbox" name="placements[]" value="{{ $placement->value }}" @checked(in_array($placement->value, old('placements', $previous?->placements ?? [])))
                                   class="rounded border-gray-300 text-sky-600 focus:ring-sky-500 dark:border-gray-600 dark:bg-gray-900">
                            {{ $placement->label() }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="font-semibold text-gray-900 dark:text-white">¿Cuántas pensás imprimir?</span>
                    <input type="number" name="quantity" required min="1" max="10000" value="{{ old('quantity', $previous?->quantity) }}" placeholder="Ej.: 20"
                           class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">Un número aproximado alcanza.</span>
                </label>
                <label class="block">
                    <span class="font-semibold text-gray-900 dark:text-white">Imprenta <span class="font-normal text-gray-500">(opcional)</span></span>
                    <input type="text" name="print_shop" maxlength="160" value="{{ old('print_shop', $previous?->print_shop) }}" placeholder="Nombre de la imprenta o «la imprimo yo»"
                           class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                </label>
            </div>

            <label class="block">
                <span class="font-semibold text-gray-900 dark:text-white">¿Por qué querés sumarte?</span>
                <textarea name="reason" required minlength="20" maxlength="1000" rows="4"
                          placeholder="Ej.: Tengo una veterinaria en el barrio y quiero pegarlas en los locales de la zona."
                          class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">{{ old('reason', $previous?->reason) }}</textarea>
            </label>

            <div class="flex flex-wrap items-center gap-4 border-t border-gray-200 pt-6 dark:border-gray-700">
                <button type="submit" class="rounded-xl bg-sky-700 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-sky-800 dark:bg-sky-500 dark:text-sky-950 dark:hover:bg-sky-400">
                    Enviar pedido
                </button>
                <p class="text-sm text-gray-500 dark:text-gray-400">Te avisamos por email cuando lo revisemos.</p>
            </div>
        </form>
    </div>
</div>

@endsection
