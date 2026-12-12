@if($isImpersonating)
<div class="bg-amber-500 text-white shadow-lg sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3">
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-4">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
        </svg>
        <div>
          <p class="font-semibold text-base">
            Estás suplantando a {{ $impersonatedUser?->name ?? 'usuario desconocido' }}
          </p>
          <p class="text-sm text-amber-100">
            Cualquier acción que realices será como este usuario. Ten cuidado.
          </p>
        </div>
      </div>
      <form action="{{ route('admin.impersonate.stop') }}" method="POST">
        @csrf
        <button type="submit"
                class="inline-flex items-center px-4 py-2 border border-white text-sm font-medium rounded-md text-amber-500 bg-white hover:bg-amber-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white transition-colors">
          <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
          Detener Suplantación
        </button>
      </form>
    </div>
  </div>
</div>
@endif
