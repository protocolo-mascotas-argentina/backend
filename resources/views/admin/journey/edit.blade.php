@extends('layouts.admin')

@section('title', 'Editar paso del recorrido')

@section('content')
<div class="bg-white dark:bg-gray-800 py-6 sm:py-8">
    <div class="mx-auto max-w-3xl px-6 lg:px-8">
        <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white py-6">Editar paso</h2>

        @if ($errors->any())
            <div class="dui-alert dui-alert-error mb-6">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.journey.update', $step) }}">
            @method('PUT')
            @include('admin.journey._form', [
                'step' => $step,
                'personas' => $personas,
                'phases' => $phases,
                'speciesOptions' => $speciesOptions,
                'actionKeys' => $actionKeys,
            ])

            <div class="mt-6 flex gap-3">
                <button type="submit" class="dui-btn dui-btn-primary">Guardar</button>
                <a href="{{ route('admin.journey.index') }}" class="dui-btn dui-btn-ghost">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
