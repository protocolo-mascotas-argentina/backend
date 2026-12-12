@extends('layouts.admin')

@section('title', 'Perfil no disponible')

@section('content')
<div class="max-w-3xl mx-auto py-24 px-6">
    <div
        class="relative block w-full rounded-2xl border-2 border-dashed border-gray-300 p-12 text-center hover:border-gray-400 focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-indigo-600 dark:border-white/15 dark:hover:border-white/25 dark:focus:outline-indigo-500 transition">

        {{-- Icon --}}
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-48 w-48">
          <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
        </svg>

        {{-- Message --}}
        <h2 class="mt-4 text-xl font-semibold text-gray-900 dark:text-white">
            Este usuario aún no completó su perfil público
        </h2>

        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
            Parece que <span class="font-medium">{{ '@' . $user->username }}</span> no ha compartido información todavía.
        </p>
    </div>
</div>
@endsection
