@extends('layouts.landing')

@section('content')

@include('landing.header')

<div class="bg-gray-50 py-12 sm:py-16 dark:bg-gray-900">
    <div class="mx-auto max-w-3xl px-6 lg:px-8">
        <a href="{{ route('store.calcos.difusion') }}" class="text-sm font-semibold text-orange-700 hover:underline dark:text-orange-400">← Volver a la guía de difusión</a>

        <p class="mt-6 font-mono text-xs uppercase tracking-[0.25em] text-orange-700 dark:text-orange-400">Punto de difusión</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">Registrar un local con calco</h1>
        <p class="mt-3 text-gray-600 dark:text-gray-300">
            Lo puede registrar quien es responsable del local o quien pegó la calco con su permiso.
            Con esto llevamos la cuenta de los puntos de difusión y le agradecemos en redes.
        </p>

        <form method="POST" action="{{ route('store.calcos.difusion.venues.store') }}"
              x-data="{ registrant: @js(old('registrant', $difusor ? \App\Enums\CalcoVenueRegistrant::Difusor->value : null)) }"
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
                <legend class="font-semibold text-gray-900 dark:text-white">¿Quién lo registra?</legend>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach($registrants as $registrant)
                        <label class="flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 has-[:checked]:border-orange-500 has-[:checked]:bg-orange-50 dark:border-gray-700 dark:text-gray-100 dark:has-[:checked]:bg-orange-950/40">
                            <input type="radio" name="registrant" value="{{ $registrant->value }}" x-model="registrant" required class="border-gray-300 text-orange-600 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900">
                            {{ $registrant->value === 'owner' ? 'Soy el responsable del local' : 'Pegué la calco con su permiso' }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="font-semibold text-gray-900 dark:text-white">Nombre del local</span>
                    <input type="text" name="name" required maxlength="160" value="{{ old('name') }}" placeholder="Ej.: Veterinaria San Roque"
                           class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                </label>
                <label class="block">
                    <span class="font-semibold text-gray-900 dark:text-white">Tipo de local</span>
                    <select name="type" required class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Elegí una opción</option>
                        @foreach($types as $type)
                            <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block sm:col-span-2">
                    <span class="font-semibold text-gray-900 dark:text-white">Dirección o esquina</span>
                    <input type="text" name="address" required maxlength="200" value="{{ old('address') }}" placeholder="Ej.: Av. Colón 1234 o Colón y Salta"
                           class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                </label>
                <label class="block">
                    <span class="font-semibold text-gray-900 dark:text-white">Localidad</span>
                    <input type="text" name="city" required maxlength="120" value="{{ old('city', $difusor?->city) }}" placeholder="Ej.: Mar del Plata"
                           class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                </label>
                <label class="block">
                    <span class="font-semibold text-gray-900 dark:text-white">Provincia</span>
                    <select name="province" required class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Elegí una provincia</option>
                        @foreach($provinces as $province)
                            <option value="{{ $province }}" @selected(old('province', $difusor?->province) === $province)>{{ $province }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="font-semibold text-gray-900 dark:text-white">Instagram o Facebook <span class="font-normal text-gray-500">(opcional)</span></span>
                    <input type="text" name="social" maxlength="160" value="{{ old('social') }}" placeholder="@veterinariasanroque"
                           class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">Para etiquetarlo cuando le agradezcamos.</span>
                </label>
                <label class="block">
                    <span class="font-semibold text-gray-900 dark:text-white">Número de calco o código <span class="font-normal text-gray-500">(opcional)</span></span>
                    <input type="text" name="calco_reference" maxlength="60" value="{{ old('calco_reference') }}" placeholder="Ej.: 0123 o MisionMascotaCalco-12"
                           class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                </label>
            </div>

            <label class="flex items-start gap-3 rounded-xl bg-orange-50 p-4 text-sm text-gray-800 dark:bg-orange-950/30 dark:text-gray-100">
                <input type="checkbox" name="owner_consent" value="1" required @checked(old('owner_consent'))
                       class="mt-0.5 rounded border-gray-300 text-orange-600 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900">
                <span x-text="registrant === 'owner' ? 'Soy responsable del local y quiero que figure como punto de difusión de Misión Mascota.' : 'El responsable del local está de acuerdo con la calco y con que lo registremos.'">
                    El responsable del local está de acuerdo con la calco y con que lo registremos.
                </span>
            </label>

            <div class="flex flex-wrap items-center gap-4 border-t border-gray-200 pt-6 dark:border-gray-700">
                <button type="submit" class="rounded-full bg-orange-600 px-7 py-3 font-semibold text-white transition hover:bg-orange-700">Registrar local</button>
                <p class="text-sm text-gray-500 dark:text-gray-400">No mostramos la dirección en el sitio.</p>
            </div>
        </form>
    </div>
</div>

@endsection
