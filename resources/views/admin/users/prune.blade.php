@extends('layouts.dashboard')

@section('title', 'Eliminar cuenta - Misión Mascota')

@section('heading', 'Eliminar cuenta bloqueada')
@section('subheading', 'Se borra para siempre. No se puede deshacer.')

@section('content')
    @include('admin._flash')

    <x-dashboard.panel :title="$user->name" :subtitle="$user->email">
        <div class="flex flex-col gap-4">
            <dl class="grid gap-2 text-sm sm:grid-cols-2">
                <div><dt class="text-base-content/60">Cuenta</dt><dd>#{{ $user->id }} · se registró {{ $user->created_at?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-base-content/60">Bloqueada</dt><dd>{{ $user->banned_at?->format('d/m/Y H:i') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-base-content/60">Motivo del bloqueo</dt><dd>{{ $user->ban_reason ?: '—' }}</dd></div>
                @if ($user->intake?->about)
                    <div class="sm:col-span-2"><dt class="text-base-content/60">Lo que contó al registrarse</dt><dd class="whitespace-pre-line">{{ $user->intake->about }}</dd></div>
                @endif
            </dl>

            <div>
                <h3 class="font-semibold">Se elimina para siempre</h3>
                <ul class="mt-2 flex list-disc flex-col gap-1 pl-5 text-sm">
                    <li>{{ $preview['posts'] }} publicaciones (con sus fotos, comparaciones, mensajes y comentarios)</li>
                    <li>{{ $preview['form_submissions'] }} formularios enviados</li>
                    <li>{{ $preview['conversations'] }} conversaciones que inició y {{ $preview['messages'] }} mensajes</li>
                    <li>{{ $preview['comments'] }} comentarios y {{ $preview['votes'] }} votos</li>
                    <li>La cuenta, sus contactos y su historial de visitas</li>
                </ul>
            </div>


            <p class="text-sm">Su email{{ $user->google_id ? ', su cuenta de Google' : '' }}{{ $user->facebook_id ? ', su cuenta de Facebook' : '' }} quedan en la lista de bloqueo y no podrán volver a registrarse.</p>

            <form method="POST" action="{{ route('admin.users.prune.destroy', $user) }}" class="flex flex-col gap-3">
                @csrf
                @method('DELETE')

                <label for="confirm_email" class="text-sm">Para confirmar, escribí el email de la cuenta: <strong>{{ $user->email }}</strong></label>
                <input type="text" id="confirm_email" name="confirm_email" required autocomplete="off"
                       class="dui-input dui-input-bordered w-full max-w-md">
                @error('confirm_email') <p class="text-sm text-error">{{ $message }}</p> @enderror

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.users.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
                    <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Eliminar para siempre</button>
                </div>
            </form>
        </div>
    </x-dashboard.panel>
@endsection
