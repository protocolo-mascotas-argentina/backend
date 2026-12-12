@extends('layouts.dashboard')

@section('title', 'Editar grupo')
@section('heading', 'Editar grupo')
@section('subheading', $group->name)

@section('content')
    <div class="flex w-full max-w-3xl flex-col gap-6">
        @include('admin.social-groups._flash')

        <form method="POST" action="{{ route('admin.social-groups.update', $group) }}">
            @csrf
            @method('PUT')
            @include('admin.social-groups._form', ['submitLabel' => 'Guardar cambios'])
        </form>
    </div>
@endsection
