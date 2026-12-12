@extends('layouts.admin')

@section('title', 'Perfil de usuario')

@push('scripts')
@endpush

@section('content')
    <div class="max-w-2xl mx-auto px-3 py-8">

        {{-- CTA + Progreso --}}
        <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg shadow-sm">
            <h2 class="text-lg font-semibold text-blue-800">Completá tu bio</h2>
            <p class="text-sm text-blue-700 mt-1">
                Una bio completa ayuda a fortalecer la comunidad y facilita conexiones con otros usuarios.
            </p>

            <div class="w-full bg-blue-100 rounded-full h-2.5 mt-4">
                <div class="bg-blue-600 h-2.5 rounded-full" style="width: {{ $profile->completion_percentage }}%"></div>
            </div>
            <p class="text-xs text-blue-700 mt-1">{{ $profile->completion_percentage }}% completado</p>
        </div>

        <h1 class="text-2xl font-bold mb-6">Editar mi perfil</h1>

        @if(session('success'))
            <div class="mb-4 text-green-600">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('user.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Información básica --}}
            <h3 class="text-lg font-semibold text-gray-800">Información básica</h3>
            <hr class="mb-4 border-gray-200">

            <div>
                <label class="block text-sm font-medium text-gray-700">Nombre</label>
                <input type="text" name="name" value="{{ old('name', $profile->name) }}"
                       class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent">
                @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Apellido</label>
                <input type="text" name="lastname" value="{{ old('lastname', $profile->lastname) }}"
                       class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent">
                @error('lastname') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Bio</label>
                <textarea name="bio" rows="4"
                          class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent">{{ old('bio', $profile->bio) }}</textarea>
                @error('bio') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Avatar --}}
            <div>
                <label class="block text-sm font-medium text-gray-700">Foto de perfil</label>
                <div class="flex items-center space-x-4 mt-2">
                    @if ($profile->getFirstMediaUrl('avatar'))
                        <img src="{{ $profile->getFirstMediaUrl('avatar') }}" alt="Avatar"
                             class="w-20 h-20 rounded-full object-cover border border-gray-300">
                    @endif
                    <div class="w-full">
                        <input type="file" name="avatar"
                               class="block w-full text-sm text-gray-900 file:border file:border-gray-300 file:rounded-md file:px-3 file:py-1 file:bg-gray-50 hover:file:bg-gray-100">
                        @error('avatar') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Rol en nuestro sitio</label>
                <input list="role-options" name="role" value="{{ old('role', $profile->role) }}"
                       class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                       placeholder="Seleccioná o escribí tu rol">
                <datalist id="role-options">
                    <option value="Busco a mi mascota">
                    <option value="Encontré una mascota">
                    <option value="Avisté una mascota">
                    <option value="Soy Rescatista">
                    <option value="Soy voluntario/a de búsqueda online">
                    <option value="Soy veterinaria">
                    <option value="Soy petshop">
                    <option value="Soy paseador/a de perros">
                    <option value="Soy hogar de tránsito">
                    <option value="Soy educador/a canino/felino">
                    <option value="Soy donante">
                    <option value="Soy transportista de animales">
                    <option value="Soy ONG / Fundación">
                    <option value="Soy adoptante">
                    <option value="Soy cuidador/a de mascotas">
                    <option value="Soy difusor/a en redes">
                    <option value="Soy activista por los derechos animales">
                </datalist>
                @error('role') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Ciudad y Provincia</label>
                <input type="text" name="location" value="{{ old('location', $profile->location) }}"
                       class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent">
                @error('location') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Visibilidad del perfil --}}
            <div class="flex items-center">
                <input type="checkbox" name="is_public" value="1" {{ old('is_public', $profile->is_public) ? 'checked' : '' }}
                       class="rounded text-blue-600 border-gray-300 focus:ring focus:ring-blue-200">
                <label class="ml-2 text-sm text-gray-700">Hacer mi perfil público</label>
                @error('is_public') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Redes sociales --}}
            <h3 class="text-lg font-semibold text-gray-800 mt-8">Redes sociales</h3>
            <hr class="mb-4 border-gray-200">

            {{-- Facebook --}}
            <div>
                <label class="block text-sm font-medium text-gray-700">Enlace a Facebook</label>
                <input type="text" name="social_links[facebook]" value="{{ old('social_links.facebook', $profile->social_links['facebook'] ?? '') }}"
                       placeholder="https://www.facebook.com/usuario"
                       class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent">
                @error('social_links.facebook') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Instagram --}}
            <div>
                <label class="block text-sm font-medium text-gray-700">Enlace a Instagram</label>
                <input type="text" name="social_links[instagram]" value="{{ old('social_links.instagram', $profile->social_links['instagram'] ?? '') }}"
                       placeholder="https://www.instagram.com/usuario"
                       class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent">
                @error('social_links.instagram') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- TikTok --}}
            <div>
                <label class="block text-sm font-medium text-gray-700">Enlace a TikTok</label>
                <input type="text" name="social_links[tiktok]" value="{{ old('social_links.tiktok', $profile->social_links['tiktok'] ?? '') }}"
                       placeholder="https://www.tiktok.com/@usuario"
                       class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent">
                @error('social_links.tiktok') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Enlace a Twitter</label>
                <input type="text" name="social_links[twitter]" value="{{ old('social_links.twitter', $profile->social_links['twitter'] ?? '') }}"
                       placeholder="https://twitter.com/usuario"
                       class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent">
                @error('social_links.twitter') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Enlace a LinkedIn</label>
                <input type="text" name="social_links[linkedin]" value="{{ old('social_links.linkedin', $profile->social_links['linkedin'] ?? '') }}"
                       placeholder="https://www.linkedin.com/in/usuario"
                       class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent">
                @error('social_links.linkedin') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Submit --}}
            <div>
                <button type="submit"
                        class="bg-blue-600 text-white px-5 py-2.5 rounded-lg hover:bg-blue-700 transition font-medium shadow-md inline-flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2"
                         viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M5 13l4 4L19 7"></path>
                    </svg>
                    Guardar cambios
                </button>
                <p class="text-sm text-gray-600 mt-3">
                    Tus datos solo serán visibles dentro de la comunidad de usuarios registrados con el fin de construir un entorno más unido y seguro. 🤝
                </p>
            </div>
        </form>

        @include('user-profile._newsletter')

        <div class="mt-10 pt-6 border-t border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Contanos sobre vos</h3>
            <p class="text-sm text-gray-600 mt-1">
                {{ $intakeAnswered ? 'Podés cambiar para qué te sumaste y quién sos cuando quieras. No es público.' : 'Contanos para qué te sumaste y quién sos, así te mostramos lo que te sirve. No es público.' }}
            </p>
            <a href="{{ route('intake.show') }}" class="mt-3 inline-flex items-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                {{ $intakeAnswered ? 'Cambiar mis respuestas' : 'Contarles' }}
            </a>
        </div>

        <div class="mt-10 pt-6 border-t border-gray-200">
            <h3 class="text-lg font-semibold text-red-700">Zona peligrosa</h3>
            <p class="text-sm text-gray-600 mt-1">
                ¿Querés dejar de usar la plataforma? Podés eliminar tu cuenta de forma permanente.
            </p>
            <a href="{{ route('profile.edit') }}#delete-account"
               class="inline-block mt-3 text-sm text-red-600 hover:text-red-800 underline">
                Eliminar mi cuenta
            </a>
        </div>
    </div>
@endsection
