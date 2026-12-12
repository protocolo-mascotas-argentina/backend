<div class="rounded-md bg-gray-50 dark:bg-gray-700 p-4">
  <div class="flex">
    <div class="flex-shrink-0">
      <svg class="h-5 w-5 text-gray-400 dark:text-gray-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" />
      </svg>
    </div>
    <div class="ml-3 flex-1 md:flex md:justify-between">
      <p class="text-sm text-gray-700 dark:text-gray-300">Renová el aviso de búsqueda para confirmar que seguís con interés de recuperar a tu mascota.</p>
    </div>
  </div>
</div>

<div class="py-2">
  <h2 class="text-xl font-bold mb-4 text-gray-900 dark:text-gray-100">Renovar Aviso (Gratis)</h2>

  @if($pet->renewalExpiresAt())
  <div class="mb-4 rounded-md bg-emerald-50 dark:bg-emerald-900/30 p-4 border border-emerald-200 dark:border-emerald-700">
    <p class="text-sm text-emerald-800 dark:text-emerald-200">
      Al renovar, tu aviso se extiende por <strong>{{ $pet->renewalWindowLabel() }}</strong> y vence el
      <strong>{{ $pet->renewalExpiresAt()->format('d/m/Y') }}</strong>.
    </p>
  </div>
  @endif

  <p class="text-md mb-4 text-gray-900 dark:text-gray-100">Los datos que ingreses en la renovación son privados para comprobar que sos familia legítima, no se harán visibles en ningún lado.</p>
  <div>
    @guest
    <div class="mt-2">
      <label for="renewal_nin" class="block text-sm font-medium text-gray-700 dark:text-gray-300">DNI</label>
      <div class="mt-1">
        <input type="text" name="renewal_nin" id="renewal_nin" class="block p-2 w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Tu DNI">
      </div>
    </div>
    <div class="mt-2">
      <label for="renewal_email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
      <div class="mt-1">
        <input type="email" name="renewal_email" id="renewal_email" class="block p-2 w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Tu email">
      </div>
    </div>
    @else
    <input type="hidden" name="renewal_nin" id="renewal_nin" value="">
    <input type="hidden" name="renewal_email" id="renewal_email" value="">
    @endguest

    <div class="mt-2">
      <label for="renewal_body" class="sr-only">Dejanos un mensaje</label>
      <div>
        <textarea rows="3" name="renewal_body" id="renewal_body" class="block p-4 w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Tu mensaje... (opcional)"></textarea>
      </div>
    </div>
  </div>

  <div class="my-5 flex">
    <p class="text-red-600 dark:text-red-400 font-bold text-md">
      <svg class="w-6 h-6 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" >
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
      </svg>
        Al hacer clic, declaro que mantengo mi compromiso activo en la búsqueda de {{ $pet->name ?? 'esta mascota' }} y que estoy dispuesto/a a recibirla en mi hogar en caso de que alguien la haya encontrado. Entiendo que este compromiso es esencial para garantizar una red de búsqueda eficiente y responsable.
      </p>
  </div>

  <div class="mt-2 flex">
    <div class="flex items-center justify-center w-full">
      <button type="submit" x-data @click.prevent="renewPost()"
        class="dui-btn dui-btn-success dui-btn-sm w-full h-24">
        <svg class="h-10 w-10 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 0 0-3.7-3.7 48.678 48.678 0 0 0-7.324 0 4.006 4.006 0 0 0-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 0 0 3.7 3.7 48.656 48.656 0 0 0 7.324 0 4.006 4.006 0 0 0 3.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3-3 3" />
        </svg>
        <span class="uppercase text-2xl">Renovar Aviso (Gratis)</span>
      </button>
    </div>
  </div>

</div>

@push('scripts')
<script @cspNonce type="text/javascript">
function renewPost() {
   Swal.fire({
     title: 'Renovar publicación?',
     text: "Estás por renovar este aviso.{{ $pet->renewalExpiresAt() ? ' Se extenderá su fecha de vencimiento por '.$pet->renewalWindowLabel().' más, hasta el '.$pet->renewalExpiresAt()->format('d/m/Y').'.' : '' }} ¿Continuar?",
     icon: 'warning',
     showCancelButton: true,
     confirmButtonColor: '#3085d6',
     cancelButtonColor: '#d33',
     confirmButtonText: 'Sí, renovar!'
   }).then((result) => {
     if (result.isConfirmed) {
       runRenew();
     }
   });
}

function runRenew() {
  const renewal_nin = document.getElementById("renewal_nin").value;
  const renewal_email = document.getElementById("renewal_email").value;
  const renewal_body = document.getElementById("renewal_body").value;

  const params = {
    '_token': '{{ csrf_token() }}',
    'renewal_nin': renewal_nin,
    'renewal_email': renewal_email,
    'renewal_body': renewal_body
  };

  fetch('{{ route('pet.renew.execute', $pet) }}', {
    cache: 'no-cache',
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify(params)
  })
  .then(response => {
    if (!response.ok) {
      return response.json().then(errorData => {
        // Extract status and msg from error response
        const { status, msg } = errorData;
        Swal.fire(
          'Error',
          msg || 'No pudimos renovar la publicación.',
          status
        );
        throw new Error(`${status}: ${msg}`);
      });
    }
    return response.json();
  })
  .then(jsonData => {
    Swal.fire(
      'Enviado',
      jsonData.msg || 'Tu aviso se renovó.',
      'success'
    );
    document.getElementById("renewal_body").value = '';
  })
  .catch(err => {
    console.error('Fetch error:', err);
  });
}
</script>
@endpush

@once
  @push('head')
  <script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
  @endpush
@endonce
