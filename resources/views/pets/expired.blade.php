@extends('layouts.landing')

@section('title', "Ficha de {$pet->name}")

@push('head')
<style @cspNonce type="text/css">
.faded-background {
    background-blend-mode: overlay;
    background-color: rgba(255, 255, 255, 0.85);
}
</style>
@endpush

@section('content')

@include('landing.header')

<div class="bg-white shadow rounded-lg p-6">

    <div class="text-4xl text-center py-3 mb-6 border-2 border-indigo-600 rounded-lg mx-4 text-indigo-600 bg-indigo-50 shadow-lg">
        Caso <span class="font-bold text-gray-600 tracking-wide">MMN {{ $pet->id }}</span>
    </div>

    <div class="text-center py-3 mb-6 border-2 border-red-600 rounded-lg mx-4 text-red-600 bg-red-50">
        <div class="flex items-center justify-center p-2">
            <svg class="h-8 w-8 mr-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0M10.5 8.25h3l-3 4.5h3" />
            </svg>
            <div class="text-xl font-bold uppercase">
                PUBLICACIÓN VENCIDA
            </div>
        </div>
        <div>
            Tu aviso ha sido desactivado por inactividad. Para seguir adelante con tu búsqueda, podés renovarlo haciendo clic en el botón de abajo. Es importante que las familias comprometidas mantengan activos sus avisos, ya que esto nos ayuda a priorizar y hacer más eficiente el proceso de búsqueda. Asegurate de tener la sesión iniciada para completar la renovación.
        </div>
    </div>

    <div class="text-4xl text-center py-3 mb-6 rounded-lg mx-4 text-gray-600">
        <span class="font-bold text-gray-600 tracking-wide">{{ $pet->name }}</span>
    </div>

    @if($pet->lostPet)
    <div class="text-4xl text-center py-3 mb-6 rounded-lg mx-4 text-red-600">
        <span class="font-bold text-red-600 tracking-wide">MASCOTA PERDIDA BUSCADA</span>
    </div>
    @elseif($pet->foundPet)
    <div class="text-4xl text-center py-3 mb-6 rounded-lg mx-4 text-green-600">
        <span class="font-bold text-green-600 tracking-wide">MASCOTA ENCONTRADA</span>
    </div>
    @elseif($pet->seenPet)
    <div class="text-4xl text-center py-3 mb-6 rounded-lg mx-4 text-blue-600">
        <span class="font-bold text-blue-600 tracking-wide">MASCOTA AVISTADA</span>
    </div>
    @endif

    <div class="flex flex-col items-center">
        @if($pet->lostPet)
        <img src="{{ $pet->lostPet->getThumbnailURL() }}" class="w-64 h-64 bg-gray-300 rounded mb-4 shrink-0">
        @endif
        @if($pet->foundPet)
        <img src="{{ $pet->foundPet->getThumbnailURL() }}" class="w-64 h-64 bg-gray-300 rounded mb-4 shrink-0">
        @endif
        @if($pet->seenPet)
        <img src="{{ $pet->seenPet->getThumbnailURL() }}" class="w-64 h-64 bg-gray-300 rounded mb-4 shrink-0">
        @endif
    </div>

    {{-- Muchos avisos vencen porque la mascota ya volvió: ese cierre va antes que renovar. --}}
    @if($canReportReunion ?? false)
        <div class="max-w-md mx-auto mb-6">
            <x-pet.reunion-cta :pet="$pet" />
        </div>
    @endif

    <div id="renewal" class="col-span-4 sm:col-span-8 bg-white shadow rounded-lg p-8">
        @include('admin.pets._renew-post')
    </div>

    @can('grant waiver')
    <div class="max-w-md mx-auto mt-6 flex flex-col gap-3">
        <button id="grantRenewBtn" type="button"
            class="w-full bg-emerald-600 text-white font-bold py-3 px-4 border-b-4 border-emerald-800 hover:bg-emerald-700 hover:border-emerald-900 rounded-lg text-lg transition duration-200 flex items-center justify-center gap-2">
            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 0 0-3.7-3.7 48.678 48.678 0 0 0-7.324 0 4.006 4.006 0 0 0-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 0 0 3.7 3.7 48.656 48.656 0 0 0 7.324 0 4.006 4.006 0 0 0 3.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3-3 3" />
            </svg>
            Renovar Aviso
        </button>
    </div>
    <script @cspNonce>
    document.getElementById('grantRenewBtn').addEventListener('click', function() {
        Swal.fire({
            title: '¿Renovar aviso?',
            text: 'Se extenderá la fecha de vencimiento por {{ $pet->renewalWindowLabel() }} más, hasta el {{ $pet->renewalExpiresAt()?->format('d/m/Y') }}.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, renovar',
            cancelButtonText: 'Cancelar',
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('{{ route('pet.renew.execute', $pet) }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ renewal_nin: '', renewal_email: '', renewal_body: '' })
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(err => { Swal.fire('Error', err.msg || 'No pudimos renovar la publicación.', 'error'); throw new Error(err.msg); });
                    }
                    return response.json();
                })
                .then(data => Swal.fire('Renovado', data.msg || 'El aviso se renovó correctamente.', 'success').then(() => location.reload()))
                .catch(err => console.error('Fetch error:', err));
            }
        });
    });
    </script>
    @endcan

</div>
@endsection
