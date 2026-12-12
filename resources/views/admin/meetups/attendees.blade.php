@extends('layouts.admin')

@section('title', 'Anotados - '.$meetup->title)

@section('content')
<div class="container mx-auto p-6">
    <div class="mx-auto flex max-w-4xl flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Anotados</h1>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $meetup->title }} · {{ $meetup->scheduleLabel() }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.meetups.edit', $meetup) }}" class="dui-btn dui-btn-neutral dui-btn-sm">Editar charla</a>
                @if ($registrations->isNotEmpty())
                    <a href="{{ route('admin.meetups.attendees.export', $meetup) }}" class="dui-btn dui-btn-primary dui-btn-sm">Exportar CSV</a>
                @endif
            </div>
        </div>

        <p class="text-sm text-gray-700 dark:text-gray-300">
            <strong>{{ $registrations->count() }}</strong> personas anotadas
            @if ($meetup->capacity)
                de un cupo de {{ $meetup->capacity }}
            @endif
        </p>

        @if ($registrations->isEmpty())
            <p class="rounded-lg bg-white p-4 text-sm text-gray-500 shadow dark:bg-gray-800 dark:text-gray-400">Todavía no se anotó nadie.</p>
        @else
            <div class="overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-700 dark:text-gray-300">
                        <tr>
                            <th class="px-4 py-3">Nombre</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Anotado el</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-gray-700 dark:divide-gray-700 dark:text-gray-300">
                        @foreach ($registrations as $registration)
                            <tr>
                                <td class="px-4 py-3">{{ $registration->user->name }}</td>
                                <td class="px-4 py-3">{{ $registration->user->email }}</td>
                                <td class="px-4 py-3">{{ $registration->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
