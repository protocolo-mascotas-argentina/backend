@extends('layouts.dashboard')

@section('title', 'Comunidad de Telegram y WhatsApp - Misión Mascota')

@section('heading', 'Comunidad de Telegram y WhatsApp')
@section('subheading', 'Los enlaces de invitación a los grupos oficiales que se ofrecen dentro del sitio')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
    </div>

    <x-dashboard.panel title="Enlaces de invitación"
                       subtitle="Se muestran solo a familias con un caso de mascota perdida o encontrada">
        <form action="{{ route('admin.community.update') }}" method="POST" class="flex flex-col gap-4">
            @csrf
            @method('PUT')

            <x-dashboard.input
                name="telegram_invite_url"
                label="Enlace de invitación de Telegram"
                type="url"
                inputmode="url"
                placeholder="https://t.me/+abc123"
                :value="$settings->telegramInviteUrl" />

            <p class="text-sm text-base-content/60">
                Debe empezar con <code class="rounded bg-base-200 px-1">https://t.me/</code>. Podés rotarlo cuando quieras:
                si generás un enlace nuevo en Telegram, pegalo acá y el anterior deja de ofrecerse. Dejá el campo vacío
                para ocultar el widget de comunidad.
            </p>

            <x-dashboard.input
                name="whatsapp_group_url"
                label="Enlace de invitación al grupo de WhatsApp"
                type="url"
                inputmode="url"
                placeholder="https://chat.whatsapp.com/abc123"
                :value="$settings->whatsappGroupUrl" />

            <p class="text-sm text-base-content/60">
                Debe empezar con <code class="rounded bg-base-200 px-1">https://chat.whatsapp.com/</code>. Si restablecés el
                enlace en WhatsApp, pegá el nuevo acá. Dejá el campo vacío para dejar de ofrecer el grupo.
            </p>

            <div class="border-t border-base-300 pt-4">
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
