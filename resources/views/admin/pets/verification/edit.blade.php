@extends('layouts.admin')

@push('scripts')
<script @cspNonce>
document.addEventListener('alpine:init', () => {
    Alpine.data('petVerification', () => ({
        coat_color_1: @json($pet->coat_color_1),
        coat_color_2: @json($pet->coat_color_2),
        coat_color_3: @json($pet->coat_color_3),
        countdown: 0,
        countdownInterval: null,
        isSaving: false,

        init() {
            // Watch for changes in any color
            this.$watch('coat_color_1', () => this.startCountdown());
            this.$watch('coat_color_2', () => this.startCountdown());
            this.$watch('coat_color_3', () => this.startCountdown());
        },

        startCountdown() {
            // Clear existing countdown
            if (this.countdownInterval) {
                clearInterval(this.countdownInterval);
            }

            // Start 3-second countdown
            this.countdown = 3;

            this.countdownInterval = setInterval(() => {
                this.countdown--;

                if (this.countdown <= 0) {
                    clearInterval(this.countdownInterval);
                    this.save();
                }
            }, 1000);
        },

        async save() {
            if (this.isSaving) return;

            this.isSaving = true;

            try {
                const response = await fetch('{{ route('admin.pets.verification.update', $pet) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        coat_color_1: this.coat_color_1,
                        coat_color_2: this.coat_color_2,
                        coat_color_3: this.coat_color_3,
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    window.Swal.fire({
                        icon: 'success',
                        title: 'Guardado',
                        text: 'Los colores han sido verificados y guardados.',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = '{{ route('admin.pets.verification.index') }}';
                    });
                } else {
                    throw new Error(data.message || 'Error al guardar');
                }
            } catch (error) {
                window.Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Hubo un error al guardar los cambios',
                });
            } finally {
                this.isSaving = false;
            }
        },

        cancelCountdown() {
            if (this.countdownInterval) {
                clearInterval(this.countdownInterval);
                this.countdown = 0;
            }
        }
    }));
});
</script>
@endpush

@section('content')
<div class="bg-white py-6 sm:py-8" x-data="petVerification">
  <div class="mx-auto max-w-4xl px-6 lg:px-8">

    <!-- Header -->
    <div class="mb-8">
      <a href="{{ route('admin.pets.verification.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900 mb-4 inline-block">
        ← Volver a la lista
      </a>
      <h2 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Verificar Mascota</h2>
      <p class="mt-2 text-lg text-gray-600">{{ $pet->name ?? 'Sin nombre' }} (ID: {{ $pet->id }})</p>
    </div>

    <!-- Pet Info Card -->
    <div class="mb-8 bg-gray-50 rounded-lg p-6">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div>
          <p class="text-sm text-gray-500">Especie</p>
          <p class="font-semibold">{{ $pet->species === 'dog' ? 'Perro' : 'Gato' }}</p>
        </div>
        <div>
          <p class="text-sm text-gray-500">Raza</p>
          <p class="font-semibold">{{ $pet->breed ?? 'S/D' }}</p>
        </div>
        <div>
          <p class="text-sm text-gray-500">Tamaño</p>
          <p class="font-semibold">{{ $pet->size ?? 'S/D' }}</p>
        </div>
        <div>
          <p class="text-sm text-gray-500">Tipo</p>
          <p class="font-semibold">
            @if($pet->lostPet)
              Perdido
            @elseif($pet->foundPet)
              Encontrado
            @elseif($pet->seenPet)
              Avistado
            @endif
          </p>
        </div>
      </div>

      @if($pet->description)
      <div class="mt-4">
        <p class="text-sm text-gray-500">Descripción</p>
        <p class="text-sm">{{ $pet->description }}</p>
      </div>
      @endif
    </div>

    <!-- Countdown Badge -->
    <div x-show="countdown > 0" class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg flex items-center justify-between">
      <div class="flex items-center gap-3">
        <svg class="animate-spin h-5 w-5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span class="text-blue-900 font-medium">Guardando automáticamente en <span x-text="countdown"></span> segundo(s)...</span>
      </div>
      <button @click="cancelCountdown()" class="text-sm text-blue-700 hover:text-blue-900 underline">
        Cancelar
      </button>
    </div>

    <!-- Saving Indicator -->
    <div x-show="isSaving" class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg flex items-center gap-3">
      <svg class="animate-spin h-5 w-5 text-green-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
      </svg>
      <span class="text-green-900 font-medium">Guardando...</span>
    </div>

    <!-- Color Selectors -->
    <div class="space-y-8">

      <!-- Color 1 -->
      <div>
        <label class="block text-lg font-semibold text-gray-900 mb-3">
          Color Principal
          <span x-show="!coat_color_1" class="text-gray-500 font-normal text-sm">(no seleccionado)</span>
        </label>

        <!-- Selected Color Preview -->
        <div x-show="coat_color_1" class="mb-4 p-4 bg-gray-50 rounded-lg border border-gray-200 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-16 h-16 rounded-lg border-2 border-gray-300" :style="'background-color: ' + coat_color_1"></div>
            <span class="text-sm font-medium text-gray-700">Color seleccionado</span>
          </div>
          <button type="button" @click="coat_color_1 = null" class="dui-btn dui-btn-error dui-btn-sm">
            Limpiar
          </button>
        </div>

        <!-- Color Palette Grid -->
        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3">
          @foreach($coatColors as $color)
          <button type="button" @click="coat_color_1 = '{{ $color }}'"
            class="group relative flex flex-col items-center gap-2 p-3 rounded-lg border-2 transition-all hover:shadow-lg"
            :class="coat_color_1 === '{{ $color }}' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-300' : 'border-gray-200 hover:border-gray-300'">
            <div class="w-14 h-14 rounded-md border border-gray-300 transition-transform group-hover:scale-110"
              style="background-color: {{ $color }}"
              title="{{ $coatColorLabels[$color] ?? $color }}"></div>
            <span class="text-xs text-center text-gray-700 leading-tight line-clamp-2">
              {{ $coatColorLabels[$color] ?? $color }}
            </span>
            <svg x-show="coat_color_1 === '{{ $color }}'" class="absolute -top-2 -right-2 w-6 h-6 text-blue-600 bg-white rounded-full" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
          </button>
          @endforeach
        </div>
      </div>

      <!-- Color 2 -->
      <div>
        <label class="block text-lg font-semibold text-gray-900 mb-3">
          Color Secundario
          <span x-show="!coat_color_2" class="text-gray-500 font-normal text-sm">(no seleccionado)</span>
        </label>

        <!-- Selected Color Preview -->
        <div x-show="coat_color_2" class="mb-4 p-4 bg-gray-50 rounded-lg border border-gray-200 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-16 h-16 rounded-lg border-2 border-gray-300" :style="'background-color: ' + coat_color_2"></div>
            <span class="text-sm font-medium text-gray-700">Color seleccionado</span>
          </div>
          <button type="button" @click="coat_color_2 = null" class="dui-btn dui-btn-error dui-btn-sm">
            Limpiar
          </button>
        </div>

        <!-- Color Palette Grid -->
        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3">
          @foreach($coatColors as $color)
          <button type="button" @click="coat_color_2 = '{{ $color }}'"
            class="group relative flex flex-col items-center gap-2 p-3 rounded-lg border-2 transition-all hover:shadow-lg"
            :class="coat_color_2 === '{{ $color }}' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-300' : 'border-gray-200 hover:border-gray-300'">
            <div class="w-14 h-14 rounded-md border border-gray-300 transition-transform group-hover:scale-110"
              style="background-color: {{ $color }}"
              title="{{ $coatColorLabels[$color] ?? $color }}"></div>
            <span class="text-xs text-center text-gray-700 leading-tight line-clamp-2">
              {{ $coatColorLabels[$color] ?? $color }}
            </span>
            <svg x-show="coat_color_2 === '{{ $color }}'" class="absolute -top-2 -right-2 w-6 h-6 text-blue-600 bg-white rounded-full" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
          </button>
          @endforeach
        </div>
      </div>

      <!-- Color 3 -->
      <div>
        <label class="block text-lg font-semibold text-gray-900 mb-3">
          Color Terciario
          <span x-show="!coat_color_3" class="text-gray-500 font-normal text-sm">(no seleccionado)</span>
        </label>

        <!-- Selected Color Preview -->
        <div x-show="coat_color_3" class="mb-4 p-4 bg-gray-50 rounded-lg border border-gray-200 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-16 h-16 rounded-lg border-2 border-gray-300" :style="'background-color: ' + coat_color_3"></div>
            <span class="text-sm font-medium text-gray-700">Color seleccionado</span>
          </div>
          <button type="button" @click="coat_color_3 = null" class="dui-btn dui-btn-error dui-btn-sm">
            Limpiar
          </button>
        </div>

        <!-- Color Palette Grid -->
        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3">
          @foreach($coatColors as $color)
          <button type="button" @click="coat_color_3 = '{{ $color }}'"
            class="group relative flex flex-col items-center gap-2 p-3 rounded-lg border-2 transition-all hover:shadow-lg"
            :class="coat_color_3 === '{{ $color }}' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-300' : 'border-gray-200 hover:border-gray-300'">
            <div class="w-14 h-14 rounded-md border border-gray-300 transition-transform group-hover:scale-110"
              style="background-color: {{ $color }}"
              title="{{ $coatColorLabels[$color] ?? $color }}"></div>
            <span class="text-xs text-center text-gray-700 leading-tight line-clamp-2">
              {{ $coatColorLabels[$color] ?? $color }}
            </span>
            <svg x-show="coat_color_3 === '{{ $color }}'" class="absolute -top-2 -right-2 w-6 h-6 text-blue-600 bg-white rounded-full" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
          </button>
          @endforeach
        </div>
      </div>

    </div>

  </div>
</div>
@endsection
