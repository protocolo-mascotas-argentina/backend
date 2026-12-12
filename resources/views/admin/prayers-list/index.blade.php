@extends('layouts.dashboard')

@section('title', 'Lista de oraciones - Misión Mascota')

@section('heading', 'Lista de oraciones')
@section('subheading', 'Casos activos y pagos cuyos tutores aceptaron sumarse a la lista solidaria')

@section('content')
    @include('admin._flash')

    <x-dashboard.panel title="Texto para compartir"
                       subtitle="Se arma solo con las mascotas incluidas más abajo">
        <div x-data="prayersClipboard" class="flex flex-col gap-3">
            <textarea x-ref="text" rows="8" readonly
                      class="dui-textarea dui-textarea-bordered w-full font-mono text-sm">{{ $prayersText }}</textarea>

            <div class="flex items-center gap-3">
                <button type="button" class="dui-btn dui-btn-primary dui-btn-sm" @click="copy()">
                    <span x-show="! copied">Copiar texto</span>
                    <span x-show="copied" x-cloak>✅ Copiado</span>
                </button>
            </div>
        </div>
    </x-dashboard.panel>

    <x-dashboard.panel :title="'Mascotas incluidas ('.$pets->count().')'">
        <div class="flex flex-col gap-1">
            @forelse ($pets as $pet)
                <x-dashboard.row
                    :title="$pet->pet_name ?: 'Sin nombre'"
                    :meta="'MMN'.$pet->petable_id.' · '.ucfirst($pet->gender)"
                    icon="paw" />
            @empty
                <x-dashboard.empty
                    icon="paw"
                    title="Lista vacía"
                    description="No hay mascotas activas anotadas en la lista de oraciones." />
            @endforelse
        </div>
    </x-dashboard.panel>
@endsection

@push('scripts')
    <script @cspNonce>
        document.addEventListener('alpine:init', () => {
            Alpine.data('prayersClipboard', () => ({
                copied: false,

                copy() {
                    navigator.clipboard.writeText(this.$refs.text.value);
                    this.copied = true;
                    setTimeout(() => this.copied = false, 2000);
                },
            }));
        });
    </script>
@endpush
