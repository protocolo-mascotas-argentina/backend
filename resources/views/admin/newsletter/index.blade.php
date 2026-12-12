@extends('layouts.dashboard')

@section('title', 'Boletines - Misión Mascota')

@section('heading', 'Boletines (MailerLite)')
@section('subheading', 'Cada boletín se sirve desde un grupo de MailerLite; sin grupo asignado no se ofrece')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
    </div>

    @unless ($isConfigured)
        <div class="dui-alert dui-alert-warning">
            <span>
                Falta <code class="rounded bg-base-200 px-1">MAILERLITE_API_TOKEN</code> en el entorno. Sin token no se
                pueden listar grupos ni sincronizar suscriptores.
            </span>
        </div>
    @endunless

    @if ($connectionError)
        <div class="dui-alert dui-alert-error">
            <span>{{ $connectionError }}</span>
        </div>
    @endif

    <x-dashboard.panel title="Asignación de grupos"
                       subtitle="La lista se toma de la cuenta en vivo, así que no hay IDs escritos a mano">
        <form action="{{ route('admin.newsletter.update') }}" method="POST" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            <x-dashboard.checkbox
                name="enabled"
                label="Integración activa"
                submit-false
                hint="Si la desactivás dejamos de sincronizar con MailerLite y ocultamos el formulario de preferencias. Los consentimientos ya registrados se conservan."
                :checked="$settings->enabled" />

            <div class="flex flex-col gap-4 border-t border-base-300 pt-4">
                @foreach ($audiences as $audience)
                    @if (count($groups) > 0)
                        <x-dashboard.select
                            :name="'groups['.$audience->value.']'"
                            :label="$audience->label()"
                            :hint="$audience->description()"
                            placeholder="— Sin asignar —"
                            :selected="$settings->groupIdFor($audience)"
                            :options="$groupOptions" />
                    @else
                        <x-dashboard.input
                            :name="'groups['.$audience->value.']'"
                            :label="$audience->label()"
                            placeholder="ID del grupo"
                            hint="No pudimos listar los grupos de MailerLite; ingresá el ID a mano."
                            :value="$settings->groupIdFor($audience)" />
                    @endif
                @endforeach
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-base-300 pt-4">
                <a href="{{ route('admin.newsletter.index', ['refresh' => 1]) }}" class="text-sm text-primary hover:underline">
                    Actualizar lista de grupos
                </a>
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
