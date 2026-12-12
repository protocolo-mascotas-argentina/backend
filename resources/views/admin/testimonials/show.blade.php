@extends('layouts.dashboard')

@section('title', 'Testimonio #'.$testimonial->id.' - Misión Mascota')

@section('heading', 'Testimonio #'.$testimonial->id)
@section('subheading', 'Recibido el '.$testimonial->created_at->format('d/m/Y H:i'))

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.testimonials.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a testimonios
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if ($testimonial->approved)
                <span class="dui-badge dui-badge-success dui-badge-sm">Aprobado</span>
            @else
                <span class="dui-badge dui-badge-warning dui-badge-sm">Pendiente</span>
            @endif

            @if ($testimonial->consent)
                <span class="dui-badge dui-badge-success dui-badge-sm">Con consentimiento</span>
            @else
                <span class="dui-badge dui-badge-error dui-badge-sm">Sin consentimiento</span>
            @endif
        </div>
    </div>

    @unless ($testimonial->consent)
        <div class="dui-alert dui-alert-warning">
            <x-dashboard.icon name="warning" class="h-5 w-5" />
            <span>Sin consentimiento no se publica en el sitio, aunque esté aprobado.</span>
        </div>
    @endunless

    <x-dashboard.panel title="Datos del testimonio">
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs uppercase tracking-wide text-base-content/50">Persona</dt>
                <dd class="mt-1 font-medium">{{ $testimonial->person_name }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-base-content/50">Mascota</dt>
                <dd class="mt-1 font-medium">{{ $testimonial->pet_name }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-base-content/50">Caso</dt>
                <dd class="mt-1 font-mono text-sm">{{ $testimonial->case_number ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-base-content/50">Rating</dt>
                <dd class="mt-1"><x-ui.rating-stars :rating="$testimonial->rating" /></dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-base-content/50">Prioridad</dt>
                <dd class="mt-1 font-mono text-sm">{{ $testimonial->priority }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-base-content/50">Actualizado</dt>
                <dd class="mt-1 text-sm">{{ $testimonial->updated_at->format('d/m/Y H:i') }}</dd>
            </div>
            @if ($testimonial->reunitedPet)
                <div class="sm:col-span-2">
                    <dt class="text-xs uppercase tracking-wide text-base-content/50">Reencuentro vinculado</dt>
                    <dd class="mt-1 text-sm">
                        {{ $testimonial->reunitedPet->pet_name }}
                        @if ($testimonial->reunitedPet->reunited_at)
                            · {{ $testimonial->reunitedPet->reunited_at->format('d/m/Y') }}
                        @endif
                    </dd>
                </div>
            @endif
        </dl>
    </x-dashboard.panel>

    <x-dashboard.panel title="Mensaje público" subtitle="Es el texto que se muestra en el sitio">
        <blockquote class="whitespace-pre-line border-l-4 border-primary pl-4 text-base leading-relaxed">{{ $testimonial->public_message }}</blockquote>
    </x-dashboard.panel>

    <x-dashboard.panel title="Mensaje privado" subtitle="Uso interno: no se publica">
        @if (filled($testimonial->private_message))
            <blockquote class="whitespace-pre-line border-l-4 border-base-300 pl-4 text-base leading-relaxed">{{ $testimonial->private_message }}</blockquote>
        @else
            <p class="text-sm text-base-content/50">La persona no dejó un mensaje privado.</p>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Moderación" subtitle="Sólo los testimonios aprobados se muestran en el sitio">
        <div class="flex flex-wrap gap-2">
            @can('approve testimonial')
                @if ($testimonial->approved)
                    <form method="POST" action="{{ route('admin.testimonials.reject', $testimonial) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="dui-btn dui-btn-warning dui-btn-sm">Rechazar testimonio</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.testimonials.approve', $testimonial) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="dui-btn dui-btn-success dui-btn-sm">Aprobar testimonio</button>
                    </form>
                @endif
            @endcan

            <a href="{{ route('admin.testimonials.edit', $testimonial) }}" class="dui-btn dui-btn-ghost dui-btn-sm">Editar</a>

            @if ($testimonial->approved && $testimonial->consent)
                <a href="{{ route('testimonials.show', $testimonial) }}" target="_blank" rel="noopener" class="dui-btn dui-btn-ghost dui-btn-sm">Ver publicado</a>
            @endif
        </div>
    </x-dashboard.panel>
@endsection
