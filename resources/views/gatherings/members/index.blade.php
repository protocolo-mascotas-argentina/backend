@extends('layouts.admin')

@section('title', 'Miembros de ' . $gathering->name)

@section('content')
    @include('landing.header')

    <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Gestión de Miembros</h1>
                    <p class="mt-2 text-gray-600 dark:text-gray-300">
                        {{ $gathering->name }}
                    </p>
                </div>
                <a
                    href="{{ route('gatherings.show', $gathering) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 dark:bg-gray-500 dark:hover:bg-gray-600"
                >
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Volver
                </a>
            </div>
        </div>

        {{-- Add Member Form --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Agregar Miembro</h2>
            <form action="{{ route('gatherings.members.store', $gathering) }}" method="POST">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label for="user_identifier" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Email o nombre de usuario
                        </label>
                        <input
                            type="text"
                            name="user_identifier"
                            id="user_identifier"
                            placeholder="usuario@email.com o @usuario"
                            required
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white @error('user_identifier') border-red-500 @enderror"
                        >
                        @error('user_identifier')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="role" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Rol
                        </label>
                        <select
                            name="role"
                            id="role"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                        >
                            <option value="member">Miembro</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4">
                    <button
                        type="submit"
                        class="w-full md:w-auto px-6 py-2 bg-purple-600 text-white font-medium rounded-md hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 dark:bg-purple-500 dark:hover:bg-purple-600"
                    >
                        Agregar Miembro
                    </button>
                </div>
            </form>
        </div>

        {{-- Members List --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">
                    Miembros Actuales ({{ $gathering->users->count() }})
                </h2>
            </div>

            @if ($gathering->users->isEmpty())
                <div class="p-12 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <p class="mt-2 text-gray-500 dark:text-gray-400">No hay miembros aún.</p>
                </div>
            @else
                <div class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach ($gathering->users as $user)
                        <div class="p-6 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                            <div class="flex items-center flex-1">
                                {{-- Avatar --}}
                                @if ($user->profile?->getAvatarUrl())
                                    <img
                                        src="{{ $user->profile->getAvatarUrl() }}"
                                        alt="{{ $user->name }}"
                                        class="w-12 h-12 rounded-full object-cover mr-4"
                                    >
                                @else
                                    <div class="w-12 h-12 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center mr-4">
                                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                        </svg>
                                    </div>
                                @endif

                                {{-- User Info --}}
                                <div class="flex-1">
                                    <div class="flex items-center">
                                        <a
                                            href="{{ route('user.profile.public', $user->username) }}"
                                            class="text-lg font-medium text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400"
                                        >
                                            {{ $user->name }}
                                        </a>
                                        @if ($user->id === $gathering->created_by)
                                            <span class="ml-2 px-2 py-1 text-xs font-medium bg-indigo-100 text-indigo-800 rounded dark:bg-indigo-900 dark:text-indigo-200">
                                                Creador
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">@{{ $user->username }}</p>
                                </div>

                                {{-- Role --}}
                                <div class="mr-4">
                                    @if ($user->pivot->role === 'admin')
                                        <span class="px-3 py-1 text-sm font-medium bg-purple-100 text-purple-800 rounded-full dark:bg-purple-900 dark:text-purple-200">
                                            Administrador
                                        </span>
                                    @else
                                        <span class="px-3 py-1 text-sm font-medium bg-gray-100 text-gray-800 rounded-full dark:bg-gray-700 dark:text-gray-200">
                                            Miembro
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Actions --}}
                            <div class="flex items-center gap-2">
                                {{-- Change Role --}}
                                <form action="{{ route('gatherings.members.updateRole', [$gathering, $user]) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="role" value="{{ $user->pivot->role === 'admin' ? 'member' : 'admin' }}">
                                    <button
                                        type="submit"
                                        class="px-3 py-1 text-sm text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 font-medium"
                                        title="{{ $user->pivot->role === 'admin' ? 'Degradar a miembro' : 'Promover a admin' }}"
                                    >
                                        {{ $user->pivot->role === 'admin' ? '↓ Degradar' : '↑ Promover' }}
                                    </button>
                                </form>

                                {{-- Remove Member --}}
                                <form
                                    action="{{ route('gatherings.members.destroy', [$gathering, $user]) }}"
                                    method="POST"
                                    class="inline"
                                    data-confirm="¿Estás seguro de que quieres eliminar este miembro?"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="px-3 py-1 text-sm text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 font-medium"
                                    >
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Success/Error Messages --}}
        @if (session('success'))
            <div class="mt-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-md p-4">
                <p class="text-sm text-green-800 dark:text-green-200">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-md p-4">
                <ul class="list-disc list-inside text-sm text-red-800 dark:text-red-200">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection
