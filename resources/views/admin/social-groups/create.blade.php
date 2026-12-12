@extends('layouts.dashboard')

@section('title', 'Nuevo grupo')
@section('heading', 'Nuevo grupo')
@section('subheading', 'Cargá un grupo comunitario para recomendarlo en las fichas de su zona')

@section('content')
    <div class="flex w-full max-w-3xl flex-col gap-6">
        @include('admin.social-groups._flash')

        <form method="POST" action="{{ route('admin.social-groups.store') }}">
            @csrf
            @include('admin.social-groups._form', ['group' => null, 'submitLabel' => 'Guardar grupo'])
        </form>
    </div>
@endsection
