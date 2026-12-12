@extends('layouts.dashboard')

@section('title', 'Editar contacto - Misión Mascota')

@section('heading', 'Editar contacto #'.$contact->id)
@section('subheading', 'Datos de la persona y sus publicaciones asociadas')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.contacts.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a la lista de contactos
        </a>
    </div>

    @if ($bouncedAt)
        <div class="dui-alert dui-alert-error">
            <span>
                ⚠️ El email rebotó el {{ $bouncedAt }}
                @if ($contact->email_bounce_type)
                    ({{ $contact->email_bounce_type }})
                @endif
            </span>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Perdidos"
            :value="$contact->lostPets->count()"
            hint="Publicaciones del contacto"
            icon="search"
            tone="error" />

        <x-dashboard.stat
            label="Encontrados"
            :value="$contact->foundPets->count()"
            hint="Publicaciones del contacto"
            icon="heart"
            tone="success" />

        <x-dashboard.stat
            label="Usuario"
            :value="$contact->user?->username ?? $contact->user?->name ?? 'Sin cuenta'"
            hint="Cuenta asociada"
            icon="user"
            :tone="$contact->user ? 'info' : 'secondary'" />

        <x-dashboard.stat
            label="Alta"
            :value="$contact->created_at->format('d/m/Y')"
            hint="Fecha de creación"
            icon="clock"
            tone="primary" />
    </div>

    <x-dashboard.panel title="Datos del contacto" subtitle="Se registra en la actividad quién los modificó y qué valores cambiaron">
        @cannot('system')
            <div class="dui-alert dui-alert-info">
                <span>Solo lectura: no tenés permiso para modificar los datos de contacto.</span>
            </div>
        @endcannot

        <form method="POST" action="{{ route('admin.contacts.update', $contact) }}" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-dashboard.input name="firstname" label="Nombre" :value="$contact->firstname" required />

                <x-dashboard.input name="lastname" label="Apellido" :value="$contact->lastname" />

                <x-dashboard.select name="gender" label="Género" :selected="$contact->gender" required
                                    :options="['M' => 'Masculino', 'F' => 'Femenino']" />

                <x-dashboard.input name="birthdate" label="Fecha de nacimiento" type="date"
                                   :value="$contact->birthdate?->format('Y-m-d')" />

                <x-dashboard.input name="email" label="Email" type="email" :value="$contact->email" />

                <x-dashboard.input name="mobile" label="Teléfono móvil" :value="$contact->mobile" />

                <x-dashboard.input name="instagram" label="Instagram" :value="$contact->instagram"
                                   placeholder="usuario" />

                <x-dashboard.input name="nin" label="DNI" :value="$contact->nin" />

                <x-dashboard.input name="job" label="Ocupación" :value="$contact->job" />

                <x-dashboard.textarea name="notes" label="Notas" :value="$contact->notes" class="md:col-span-2" />
            </div>

            <div class="flex flex-wrap gap-2 border-t border-base-300 pt-4">
                @can('system')
                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar cambios</button>
                @endcan
                <a href="{{ route('admin.contacts.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Volver</a>
            </div>
        </form>
    </x-dashboard.panel>

    @if ($contact->lostPets->isNotEmpty())
        <x-dashboard.panel id="lost-pets-section"
                           :title="'Mascotas perdidas ('.$contact->lostPets->count().')'">
            <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                @foreach ($contact->lostPets as $lostPet)
                    <x-dashboard.row
                        :title="'MMN '.$lostPet->petable_id.' — '.($lostPet->pet_name ?: 'Sin nombre')"
                        :meta="$lostPet->lost_at->format('d/m/Y')"
                        :href="route('pet.profile', $lostPet->petable_id)"
                        icon="search"
                        badge="Perdido"
                        badgeTone="error" />
                @endforeach
            </div>
        </x-dashboard.panel>
    @endif

    @if ($contact->foundPets->isNotEmpty())
        <x-dashboard.panel id="found-pets-section"
                           :title="'Mascotas encontradas ('.$contact->foundPets->count().')'">
            <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                @foreach ($contact->foundPets as $foundPet)
                    <x-dashboard.row
                        :title="'MMN '.$foundPet->petable_id.' — '.($foundPet->pet_name ?: 'Sin nombre')"
                        :meta="$foundPet->found_at->format('d/m/Y')"
                        :href="route('pet.profile', $foundPet->petable_id)"
                        icon="heart"
                        badge="Encontrado"
                        badgeTone="success" />
                @endforeach
            </div>
        </x-dashboard.panel>
    @endif
@endsection
