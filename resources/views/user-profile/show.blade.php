@extends('layouts.admin')

@section('title', $profile->fullName)

@section('content')
<div class="max-w-3xl mx-auto py-12 px-6">
    <div class="bg-white rounded-2xl shadow-md p-8 flex flex-col items-center text-center">

        {{-- Avatar --}}
        <div class="relative w-32 h-32 rounded-full ring-4 ring-white shadow-md overflow-hidden bg-gray-100 flex items-center justify-center">
            @if ($profile->hasMedia('avatar'))
                <img src="{{ $profile->getFirstMediaUrl('avatar', 'thumb') }}"
                     alt="Avatar de {{ $profile->fullName }}"
                     class="w-full h-full object-cover">
            @else
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-20 w-20 text-gray-400">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
            @endif
        </div>

        {{-- Nombre completo --}}
        <h1 class="mt-6 text-3xl font-semibold text-gray-900">
            {{ $profile->fullName }}
        </h1>

        {{-- Username --}}
        <p class="text-sm text-gray-500">{{ '@' . $user->username }}</p>

        <p class="text-sm text-gray-500 mt-8">Desde {{ $user->created_at->translatedFormat('d \d\e M \d\e Y') }}</p>

        {{-- Rol / Ubicación --}}
        <div class="mt-2 text-gray-600 space-y-1">
            @if($profile->role)
                <p class="text-base font-medium">{{ $profile->role }}</p>
            @endif
            @if ($profile->location)
                <p class="text-sm text-gray-500">📍 {{ $profile->location }}</p>
            @endif
        </div>

        {{-- Confianza --}}
        @if ($user->publicReputation()->isPublic())
            <div class="mt-3 inline-flex items-center gap-2 text-sm text-gray-600">
                <x-reputation.badge :user="$user" size="md" />
                {{ $user->publicReputation()->title() }}
            </div>
        @endif

        {{-- Biografía --}}
        @if ($profile->bio)
            <div class="mt-6 text-gray-700 italic leading-relaxed max-w-xl">
                “{{ $profile->bio }}”
            </div>
        @endif

        {{-- Enlaces sociales --}}
        @if (!empty($profile->social_links))
            <div class="mt-6 flex flex-wrap justify-center gap-4">
                @foreach ($profile->social_links as $platform => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                        <span class="capitalize">{{ $platform }}</span>
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M12.293 2.293a1 1 0 011.414 0L18 6.586a1 1 0 010 1.414l-9 9a1 1 0 01-.707.293H6a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l9-9z" />
                        </svg>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- 🔒 User Activity Section (visible only for logged-in users) --}}
@auth
    <div class="mt-10 p-4 w-full max-w-4xl mx-auto">
        <h2 class="text-xl font-bold text-gray-900 mb-4">📊 Actividad del usuario</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {{-- Registro --}}
            <div class="bg-white shadow rounded-xl p-4 border text-gray-700">
                <p class="text-sm font-medium text-gray-500">Registrado</p>
                <p class="text-lg font-semibold mt-1">{{ $user->created_at->diffForHumans() }}</p>
                <p class="text-xs text-gray-400">{{ $user->created_at->format('d/m/Y H:i') }}</p>
            </div>

            {{-- Último ingreso --}}
            <div class="bg-white shadow rounded-xl p-4 border text-gray-700">
                <p class="text-sm font-medium text-gray-500">Último ingreso</p>
                <p class="text-lg font-semibold mt-1">
                    {{ $user->last_seen ? $user->last_seen->diffForHumans() : 'Nunca' }}
                </p>
                @if($user->last_seen)
                    <p class="text-xs text-gray-400">{{ $user->last_seen->format('d/m/Y H:i') }}</p>
                @endif
            </div>

            {{-- Formularios --}}
            <div class="bg-white shadow rounded-xl p-4 border text-gray-700">
                <p class="text-sm font-medium text-gray-500">Formularios enviados</p>
                <p class="text-2xl font-bold mt-1">{{ $activityStats['form_submissions'] }}</p>
            </div>

            {{-- Comentarios --}}
            <div class="bg-white shadow rounded-xl p-4 border text-gray-700">
                <p class="text-sm font-medium text-gray-500">Comentarios publicados</p>
                <p class="text-2xl font-bold mt-1">{{ $activityStats['comments'] }}</p>
            </div>

            {{-- Mascotas perdidas --}}
            <div class="bg-white shadow rounded-xl p-4 border text-gray-700">
                <p class="text-sm font-medium text-gray-500">Mascotas perdidas</p>
                <p class="text-2xl font-bold mt-1">{{ $activityStats['lost_pets'] }}</p>
            </div>

            {{-- Mascotas encontradas --}}
            <div class="bg-white shadow rounded-xl p-4 border text-gray-700">
                <p class="text-sm font-medium text-gray-500">Mascotas encontradas</p>
                <p class="text-2xl font-bold mt-1">{{ $activityStats['found_pets'] }}</p>
            </div>

            {{-- Mascotas avistadas --}}
            <div class="bg-white shadow rounded-xl p-4 border text-gray-700">
                <p class="text-sm font-medium text-gray-500">Mascotas avistadas</p>
                <p class="text-2xl font-bold mt-1">{{ $activityStats['seen_pets'] }}</p>
            </div>

            {{-- Total publicaciones --}}
            <div class="bg-white shadow rounded-xl p-4 border text-gray-700">
                <p class="text-sm font-medium text-gray-500">Total publicaciones</p>
                <p class="text-2xl font-bold mt-1">{{ $activityStats['total_publications'] }}</p>
            </div>

            {{-- Puntaje actividad --}}
            <div class="bg-white shadow rounded-xl p-4 border text-gray-700">
                <p class="text-sm font-medium text-gray-500">Puntaje de actividad</p>
                <p class="text-2xl font-bold mt-1 text-green-700">{{ $activityStats['activity_score'] }}</p>
            </div>
        </div>
    </div>
@endauth

{{-- 🐾 User’s Pets Posts --}}
<div class="mt-10 w-full max-w-3xl mx-auto p-4">

    {{-- Mascotas perdidas --}}
    @if($lostPets->count())
        <div class="mb-8">
            <h2 class="text-lg font-semibold text-gray-800 mb-3">Mascotas perdidas publicadas</h2>
            <ul class="space-y-2">
                @foreach($lostPets as $post)
                    <li>
                        <a href="{{ route('pet.profile', $post->petable_id) }}" class="text-blue-600 hover:underline">
                            {{ $post->title ?? 'Publicación sin título' }}
                        </a>
                        <span class="text-xs text-gray-500 ml-2">{{ $post->created_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Mascotas encontradas --}}
    @if($foundPets->count())
        <div class="mb-8">
            <h2 class="text-lg font-semibold text-gray-800 mb-3">Mascotas encontradas publicadas</h2>
            <ul class="space-y-2">
                @foreach($foundPets as $post)
                    <li>
                        <a href="{{ route('pet.profile', $post->petable_id) }}" class="text-blue-600 hover:underline">
                            {{ $post->title ?? 'Publicación sin título' }}
                        </a>
                        <span class="text-xs text-gray-500 ml-2">{{ $post->created_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Mascotas vistas --}}
    @if($seenPets->count())
        <div class="mb-8">
            <h2 class="text-lg font-semibold text-gray-800 mb-3">Mascotas vistas publicadas</h2>
            <ul class="space-y-2">
                @foreach($seenPets as $post)
                    <li>
                        <a href="{{ route('pet.profile', $post->petable_id) }}" class="text-blue-600 hover:underline">
                            {{ $post->title ?? 'Publicación sin título' }}
                        </a>
                        <span class="text-xs text-gray-500 ml-2">{{ $post->created_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="activity-log mt-4">
        <h4 class="text-primary mb-3">Última Actividad</h4>

        @if($activities->isNotEmpty() ?? false)
            <div class="list-group">
                @foreach($activities as $activity)
                    <div class="list-group-item py-3">
                        <div class="d-flex justify-between items-center">
                            <div>
                                <p class="mb-1 fw-semibold">
                                    {{ $activity->description }}

                                    @if($activity->subject_type === \App\Models\Pet::class && $activity->subject)
                                        <a href="{{ route('pet.profile', $activity->subject->id) }}" class="text-primary underline">{{ $activity->subject->name }}</a>
                                    @endif
                                </p>
                                <small class="text-muted">
                                    {{ $activity->created_at->translatedFormat('d M Y - h:i A') }}
                                    por <strong>{{ $activity->causer?->username ?? 'Invitado' }}</strong>
                                </small>
                            </div>
                        </div>
                    </div>

                @endforeach
            </div>
        @else
            <div class="text-center py-5">
                <p class="text-secondary fs-5 mb-0">No hay actividad registrada aún.</p>
            </div>
        @endif
    </div>

</div>
@endsection
