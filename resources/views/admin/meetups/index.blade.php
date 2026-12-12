@extends('layouts.admin')

@section('title', 'Charlas')

@section('content')
<div class="container mx-auto p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Charlas</h1>
            <p class="text-sm text-gray-600 dark:text-gray-400">Encuentros de capacitación para rescatistas, tránsitos y voluntarios.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('meetups.index') }}" target="_blank" class="dui-btn dui-btn-neutral dui-btn-sm">Ver página pública</a>
            <a href="{{ route('admin.meetups.create') }}" class="dui-btn dui-btn-primary dui-btn-sm">Nueva charla</a>
        </div>
    </div>

    <div class="mb-6 flex flex-col gap-2">
        @include('admin._flash')
    </div>

    <div class="flex flex-col gap-8">
        @include('admin.meetups._table', ['title' => 'Próximas', 'meetups' => $upcoming, 'empty' => 'No hay charlas próximas.'])
        @include('admin.meetups._table', ['title' => 'Borradores', 'meetups' => $drafts, 'empty' => 'No hay borradores.'])
        @include('admin.meetups._table', ['title' => 'Pasadas', 'meetups' => $past, 'empty' => 'Todavía no hubo charlas.'])
    </div>
</div>
@endsection
