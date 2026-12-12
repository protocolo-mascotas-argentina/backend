@extends('layouts.landing')

@section('content')

@include('landing.header')

<div class="bg-gray-50 py-12 sm:py-16 dark:bg-gray-900">
    <div class="mx-auto max-w-2xl px-6 lg:px-8">
        <p class="font-mono text-xs uppercase tracking-[0.25em] text-sky-700 dark:text-sky-400">{{ $package->code() }}</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">¿Qué pasó con tus calcos?</h1>
        <p class="mt-3 text-gray-600 dark:text-gray-300">{{ $package->contentsSummary() }} · generado el {{ $package->created_at->format('d/m/Y') }}</p>

        <form method="POST" action="{{ route('store.calcos.print.packages.followup.store', $package) }}"
              x-data="{ outcome: @js(old('print_outcome', $package->print_outcome?->value)) }"
              class="mt-8 flex flex-col gap-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8 dark:border-gray-700 dark:bg-gray-800">
            @csrf

            @if($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200" role="alert">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <fieldset>
                <legend class="font-semibold text-gray-900 dark:text-white">¿Ya las imprimiste?</legend>
                <div class="mt-3 flex flex-col gap-2">
                    @foreach($outcomes as $outcome)
                        <label class="flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50 dark:border-gray-700 dark:text-gray-100 dark:has-[:checked]:bg-sky-950/40">
                            <input type="radio" name="print_outcome" value="{{ $outcome->value }}" x-model="outcome" required class="border-gray-300 text-sky-600 focus:ring-sky-500 dark:border-gray-600 dark:bg-gray-900">
                            {{ $outcome->label() }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <label class="block" x-show="outcome === '{{ \App\Enums\CalcoPrintOutcome::Printed->value }}'" x-cloak>
                <span class="font-semibold text-gray-900 dark:text-white">¿Cuántas imprimiste?</span>
                <input type="number" name="printed_quantity" min="1" max="100000" value="{{ old('printed_quantity', $package->printed_quantity) }}" placeholder="Ej.: 25"
                       class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
            </label>

            <label class="block">
                <span class="font-semibold text-gray-900 dark:text-white">¿Dónde las pegaste o pensás pegarlas? <span class="font-normal text-gray-500">(opcional)</span></span>
                <textarea name="placed_at" rows="3" maxlength="2000" placeholder="Ej.: Veterinaria San Roque (Av. Colón 1234), petshop del barrio y mi auto."
                          class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">{{ old('placed_at', $package->placed_at) }}</textarea>
            </label>

            <button type="submit" class="self-start rounded-xl bg-sky-700 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-sky-800 dark:bg-sky-500 dark:text-sky-950 dark:hover:bg-sky-400">
                Enviar
            </button>
        </form>
    </div>
</div>

@endsection
