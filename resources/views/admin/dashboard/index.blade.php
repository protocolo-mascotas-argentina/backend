@extends('layouts.admin')

@section('title', 'Admin')

@push('scripts')
@endpush

@section('content')


<x-telegram-community-banner />

<div class="bg-base-100 text-base-content">
  <div class="mx-auto max-w-7xl px-6 py-24 sm:py-32 lg:px-8">
    <h2 class="max-w-2xl text-balance text-4xl font-semibold tracking-tight sm:text-5xl">Sumate completando tu bio. ¡Hacemos comunidad entre todos!</h2>
    <div class="mt-10 flex items-center gap-x-6">
      <a href="{{ route('user.profile.edit') }}" class="dui-btn dui-btn-primary">Editar Mi Bio</a>
    </div>
  </div>
</div>

@include('admin.dashboard._posts', ['lostPets' => $lostPets, 'foundPets' => $foundPets, 'seenPets' => $seenPets])

@if($isPendingRole)
<section class="bg-base-100 text-base-content">
    <div class="py-24 sm:py-32">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">

            <div class="dui-card mx-auto max-w-lg bg-base-200">
              <div class="dui-card-body">
                <div class="text-center">
                  <svg class="mx-auto h-12 w-12 text-base-content/40" fill="none" stroke="currentColor" viewBox="0 0 48 48" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M34 40h10v-4a6 6 0 00-10.712-3.714M34 40H14m20 0v-4a9.971 9.971 0 00-.712-3.714M14 40H4v-4a6 6 0 0110.713-3.714M14 40v-4c0-1.313.253-2.566.713-3.714m0 0A10.003 10.003 0 0124 26c4.21 0 7.813 2.602 9.288 6.286M30 14a6 6 0 11-12 0 6 6 0 0112 0zm12 6a4 4 0 11-8 0 4 4 0 018 0zm-28 0a4 4 0 11-8 0 4 4 0 018 0z" />
                  </svg>
                  <h2 class="mt-2 text-base font-semibold leading-6">Pendiente de Aprobación</h2>
                  <p class="mt-1 text-sm text-base-content/70">Tu perfil de usuario aún no tiene un rol asignado. Ni bien tengas un rol podrás acceder a las funciones específicas para poder ayudar en la búsqueda de los animalitos a través de nuestra plataforma.</p>
                </div>
              </div>
            </div>

        </div>
    </div>
</section>
@endif

<div class="bg-base-100 px-6 py-16 text-base-content sm:py-24 lg:px-8">
  <div class="mx-auto max-w-7xl">

    <div class="text-center mb-16">
      <h2 class="text-4xl font-bold tracking-tight sm:text-5xl">Panel Administrativo</h2>
      <p class="mt-4 text-lg leading-8 text-base-content/70">Herramientas para colaboradores en la búsqueda y recupero de mascotas</p>
    </div>

    {{-- Gestión de Publicaciones --}}
    <div class="mb-16">
      <div class="mb-8">
        <h3 class="text-2xl font-bold border-l-4 border-pink-500 pl-4">Gestión de Publicaciones</h3>
        <p class="mt-2 text-sm text-base-content/70 pl-4">Administrar formularios, reencuentros y avistamientos</p>
      </div>
      <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.section-card color="pink" title="Formularios Pendientes" url="{{ route('admin.submissions.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
          </x-slot>
          Revisar y procesar formularios de nuevas publicaciones
        </x-ui.section-card>

        <x-ui.section-card color="pink" title="Reencuentros Pendientes" url="{{ route('admin.reunited.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
            </svg>
          </x-slot>
          Aprobar solicitudes de mascotas reencontradas
        </x-ui.section-card>

        <x-ui.section-card color="pink" title="Avistamientos Rápidos" url="{{ route('admin.quick-sightings.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
          </x-slot>
          Gestionar reportes de avistamientos rápidos
        </x-ui.section-card>

        <x-ui.section-card color="pink" title="Comparar Formularios" url="{{ route('admin.submissions.diff.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
            </svg>
          </x-slot>
          Comparar dos formularios para detectar duplicados
        </x-ui.section-card>


        @if(! is_null($familiesCount))
        <x-ui.section-card color="indigo" title="Familias de avisos · {{ $familiesCount }}" url="{{ route('admin.families.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
            </svg>
          </x-slot>
          Quiénes gestionan cada aviso, invitaciones y cambios de titular
        </x-ui.section-card>
        @endif
      </div>
    </div>

    {{-- Mascotas --}}
    <div class="mb-16">
      <div class="mb-8">
        <h3 class="text-2xl font-bold border-l-4 border-blue-500 pl-4">Mascotas</h3>
        <p class="mt-2 text-sm text-base-content/70 pl-4">Buscar, editar y gestionar mascotas en la plataforma</p>
      </div>
      <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.section-card color="blue" title="Todas las Mascotas" url="{{ route('admin.pets.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
            </svg>
          </x-slot>
          Lista completa de todas las mascotas en la plataforma
        </x-ui.section-card>

        <x-ui.section-card color="blue" title="Buscar Mascota" url="{{ route('find-pets.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </x-slot>
          Buscar mascotas por nombre, características o ubicación
        </x-ui.section-card>

        <x-ui.section-card color="blue" title="Buscar por Código" url="{{ route('find-post.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
            </svg>
          </x-slot>
          Encontrar publicación usando el código único
        </x-ui.section-card>

        <x-ui.section-card color="emerald" title="Similitudes: Perdidos vs Encontrados" url="{{ route('pet.matches.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
          </x-slot>
          Comparaciones entre mascotas perdidas y encontradas
        </x-ui.section-card>

        <x-ui.section-card color="emerald" title="Similitudes: Perdidos vs Avistados" url="{{ route('pet.sightseeings.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
          </x-slot>
          Comparaciones entre mascotas perdidas y avistadas
        </x-ui.section-card>
      </div>
    </div>

    {{-- Usuarios --}}
    <div class="mb-16">
      <div class="mb-8">
        <h3 class="text-2xl font-bold border-l-4 border-indigo-500 pl-4">Usuarios</h3>
        <p class="mt-2 text-sm text-base-content/70 pl-4">Administrar usuarios y permisos</p>
      </div>
      <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.section-card color="indigo" title="Lista de Usuarios" url="{{ route('admin.users.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
          </x-slot>
          Ver y gestionar todos los usuarios registrados
        </x-ui.section-card>

        @can('associate user')
        <x-ui.section-card color="indigo" title="Asociar Usuario" url="{{ route('moderation.associate-user.create') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
            </svg>
          </x-slot>
          Vincular usuarios registrados a publicaciones existentes
        </x-ui.section-card>
        @endcan

        @can('manage meetups')
        <x-ui.section-card color="indigo" title="Charlas" url="{{ route('admin.meetups.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
          </x-slot>
          Anunciar encuentros de capacitación para rescatistas, tránsitos y voluntarios
        </x-ui.section-card>
        @endcan
      </div>
    </div>

    {{-- Sistema --}}
    <div class="mb-16">
      <div class="mb-8">
        <h3 class="text-2xl font-bold border-l-4 border-violet-500 pl-4">Sistema</h3>
        <p class="mt-2 text-sm text-base-content/70 pl-4">Configuración, herramientas y mantenimiento del sistema</p>
      </div>
      <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.section-card color="violet" title="Recordatorios de Expiración Perdidos" url="{{ route('admin.expiry-reminders.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
          </x-slot>
          Enviar recordatorios a usuarios con posts próximos a expirar mascotas perdidas
        </x-ui.section-card>

        <x-ui.section-card color="violet" title="Recordatorios de Expiración Transito" url="{{ route('admin.expiry-reminders.found-pets') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
          </x-slot>
          Enviar recordatorios a usuarios con posts próximos a expirar mascotas encontradas
        </x-ui.section-card>

        @can('system')
        <x-ui.section-card color="violet" title="Preguntas Frecuentes" url="{{ route('admin.faqs.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
            </svg>
          </x-slot>
          Administrar preguntas frecuentes
        </x-ui.section-card>

        <x-ui.section-card color="violet" title="Instructivos Previos" url="{{ route('admin.pet-instructions.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
          </x-slot>
          Editar lo que se lee y acepta antes de publicar un perdido o un encontrado
        </x-ui.section-card>

        <x-ui.section-card color="violet" title="Seguimiento Apps" url="{{ route('admin.followup-app-clients.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7.5 4.5h9a3 3 0 013 3v9a3 3 0 01-3 3h-9a3 3 0 01-3-3v-9a3 3 0 013-3z" />
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 8.5h4M9.5 15.5h5" />
            </svg>
          </x-slot>
          Ver instalaciones y suscripciones de la app de seguimiento
        </x-ui.section-card>
        @endcan

        @can('view system activity')
        <x-ui.section-card color="violet" title="Actividad del Sistema" url="{{ route('admin.system.activity.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
          </x-slot>
          Registro de actividad y eventos del sistema
        </x-ui.section-card>
        @endcan

        <x-ui.section-card color="violet" title="Fondos Decorativos" url="{{ route('admin.backgrounds.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
          </x-slot>
          Administrar fondos personalizados para publicaciones
        </x-ui.section-card>

        <x-ui.section-card color="violet" title="Etiquetas" url="{{ route('admin.tags.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
            </svg>
          </x-slot>
          Gestionar etiquetas del sistema
        </x-ui.section-card>

        <x-ui.section-card color="violet" title="Uso de Etiquetas" url="{{ route('admin.tags.stats') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
          </x-slot>
          Estadísticas de uso de etiquetas en la plataforma
        </x-ui.section-card>
      </div>
    </div>

    {{-- Reportes y Herramientas --}}
    @if(auth()->user()->can('view system activity') || auth()->user()->can('instagram'))
    <div class="mb-16">
      <div class="mb-8">
        <h3 class="text-2xl font-bold border-l-4 border-amber-500 pl-4">Reportes y Herramientas</h3>
        <p class="mt-2 text-sm text-base-content/70 pl-4">Informes y herramientas especiales</p>
      </div>
      <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @can('view system activity')
        <x-ui.section-card color="amber" title="Reporte Semanal" url="{{ route('reports.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
          </x-slot>
          Resumen semanal de actividad en la plataforma
        </x-ui.section-card>
        @endcan

        @can('instagram')
        <x-ui.section-card color="amber" title="Oraciones" url="{{ route('prayers-list.index') }}">
          <x-slot name="icon">
            <svg class="w-16 h-16 sm:w-20 sm:h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </x-slot>
          Lista de oraciones para redes sociales
        </x-ui.section-card>
        @endcan
      </div>
    </div>
    @endif

  </div>
</div>

@endsection
