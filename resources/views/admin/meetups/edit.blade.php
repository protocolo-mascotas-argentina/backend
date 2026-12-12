@extends('layouts.admin')

@section('title', 'Editar charla')

@section('content')
<div class="container mx-auto p-6">
    <div class="mx-auto flex max-w-3xl flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Editar charla</h1>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('meetups.show', $meetup) }}" target="_blank" class="dui-btn dui-btn-neutral dui-btn-sm">Ver</a>
                <a href="{{ route('admin.meetups.attendees', $meetup) }}" class="dui-btn dui-btn-neutral dui-btn-sm">Anotados ({{ $meetup->attendees_count }})</a>
                <a href="{{ route('admin.meetups.create', ['duplicar' => $meetup->slug]) }}" class="dui-btn dui-btn-neutral dui-btn-sm">Duplicar</a>
            </div>
        </div>

        @if ($meetup->isCancelled())
            <div class="dui-alert dui-alert-error">
                <span>Esta charla fue cancelada el {{ $meetup->cancelled_at->format('d/m/Y H:i') }}.@if ($meetup->cancellation_reason) Motivo: {{ $meetup->cancellation_reason }}@endif</span>
            </div>
        @endif

        @if (session('warning'))
            <div class="dui-alert dui-alert-warning">
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        @include('admin._flash')

        @if ($meetup->isPublished() && $meetup->attendees_count > 0)
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Si cambiás fecha, horario, duración, modalidad, lugar o link de la llamada, avisamos por email a las {{ $meetup->attendees_count }} personas anotadas.
            </p>
        @endif

        <form action="{{ route('admin.meetups.update', $meetup) }}" method="POST" enctype="multipart/form-data" class="rounded-lg bg-white p-6 shadow-md dark:bg-gray-800">
            @method('PUT')
            @include('admin.meetups._form')
        </form>

        @if ($meetup->isPublished())
            <form action="{{ route('admin.meetups.cancel', $meetup) }}" method="POST" class="flex flex-col gap-3 rounded-lg border border-red-200 bg-white p-6 shadow-md dark:border-red-900 dark:bg-gray-800">
                @csrf
                <h2 class="text-lg font-semibold text-red-700 dark:text-red-400">Cancelar charla</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">La charla queda visible con un aviso de cancelación y avisamos por email a las personas anotadas.</p>
                <input type="text" name="cancellation_reason" maxlength="500" placeholder="Motivo (opcional, se incluye en el aviso)"
                       class="block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
                <div>
                    <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Cancelar charla</button>
                </div>
            </form>
        @endif

        @if ($meetup->canBeDeleted())
            <form action="{{ route('admin.meetups.destroy', $meetup) }}" method="POST" class="text-right">
                @csrf
                @method('DELETE')
                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-sm text-red-600">Eliminar charla</button>
            </form>
        @endif
    </div>
</div>
@endsection
