@extends('layouts.dashboard')

@section('title', $reviewList->reference().' - Listas de revisión - Misión Mascota')

@section('content')
<div x-data="reviewListWorkbench" @submit="submit($event)" class="flex flex-col gap-6">
    <div>
        <a href="{{ route('admin.review-lists.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Listas de revisión</a>
    </div>

    @include('admin._flash')

    @if (session('pair_errors'))
        <div class="dui-alert dui-alert-warning">
            <div>
                <p class="font-semibold">Algunas referencias no se pudieron agregar:</p>
                <ul class="list-inside list-disc text-sm">
                    @foreach (session('pair_errors') as $pairError)
                        <li>{{ $pairError }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if (session('copied_link'))
        <div class="dui-alert dui-alert-info" x-data="{ copied: false }">
            <div class="flex w-full flex-col gap-2">
                <p class="text-sm">Enlace personal (vence en {{ config('biz.review_lists.link_hours') }} horas). Mandalo sólo a esa familia.</p>
                <div class="flex gap-2">
                    <input type="text" readonly value="{{ session('copied_link') }}" x-ref="link" class="dui-input dui-input-bordered dui-input-sm w-full font-mono text-xs">
                    <button type="button" class="dui-btn dui-btn-sm" @click="navigator.clipboard.writeText($refs.link.value); copied = true">
                        <span x-text="copied ? '¡Copiado!' : 'Copiar'"></span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <div data-section="header" class="flex flex-col gap-4">@include('admin.review-lists.partials.header')</div>
    <div data-section="nav" class="sticky top-0 z-10">@include('admin.review-lists.partials.nav')</div>
    <div data-section="pares">@include('admin.review-lists.partials.entries')</div>
    <div data-section="agregar">@include('admin.review-lists.partials.add')</div>
    <div data-section="familias">@include('admin.review-lists.partials.families')</div>

    <x-dashboard.panel id="datos" class="scroll-mt-16" title="Datos de la lista">
        <form method="POST" action="{{ route('admin.review-lists.update', $reviewList) }}" class="flex flex-col gap-4" data-ajax>
            @csrf
            @method('PUT')

            <x-dashboard.field label="Título" name="title" required>
                <input type="text" name="title" value="{{ old('title', $reviewList->title) }}" maxlength="160" required class="dui-input dui-input-bordered w-full">
            </x-dashboard.field>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-dashboard.field label="Vence el" name="expires_on" required>
                    <input type="date" name="expires_on" value="{{ old('expires_on', $reviewList->expires_at->toDateString()) }}"
                           max="{{ $maxExpiryDate }}" required class="dui-input dui-input-bordered w-full">
                </x-dashboard.field>

                <label class="dui-label cursor-pointer justify-start gap-3 self-end">
                    <input type="hidden" name="guest_view_enabled" value="0">
                    <input type="checkbox" name="guest_view_enabled" value="1" class="dui-toggle dui-toggle-primary" @checked(old('guest_view_enabled', $reviewList->guest_view_enabled))>
                    <span class="dui-label-text">Vista de invitado (sólo lectura, sin contactos)</span>
                </label>
            </div>

            <x-dashboard.field label="Mensaje para las familias" name="public_note">
                <textarea name="public_note" rows="3" maxlength="2000" class="dui-textarea dui-textarea-bordered w-full">{{ old('public_note', $reviewList->public_note) }}</textarea>
            </x-dashboard.field>

            <x-dashboard.field label="Nota interna" name="internal_note">
                <textarea name="internal_note" rows="2" maxlength="2000" class="dui-textarea dui-textarea-bordered w-full">{{ old('internal_note', $reviewList->internal_note) }}</textarea>
            </x-dashboard.field>

            <button type="submit" class="dui-btn dui-btn-primary self-start">Guardar</button>
        </form>
    </x-dashboard.panel>
</div>
@endsection
