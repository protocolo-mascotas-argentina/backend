<div class="rounded-md bg-gray-50 dark:bg-gray-700 p-4">
  <div class="flex">
    <div class="flex-shrink-0">
      <svg class="h-5 w-5 text-gray-400 dark:text-gray-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" />
      </svg>
    </div>
    <div class="ml-3 flex-1 md:flex md:justify-between">
      <p class="text-sm text-gray-700 dark:text-gray-300">Registrar mascota adoptada.</p>
    </div>
  </div>
</div>

<div class="py-2">
  <h2 class="text-xl font-bold mb-4 text-gray-900 dark:text-gray-100">Registrar Adopción</h2>
  <p class="text-md mb-4 text-gray-900 dark:text-gray-100">Los datos que ingreses en la adopción son privados.</p>
  <div>
    @guest
    <div class="mt-2">
      <label for="adoption_nin" class="block text-sm font-medium text-gray-700 dark:text-gray-300">DNI</label>
      <div class="mt-1">
        <input type="text" name="adoption_nin" id="adoption_nin" class="block p-2 w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Tu DNI">
      </div>
    </div>
    <div class="mt-2">
      <label for="adoption_email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
      <div class="mt-1">
        <input type="email" name="adoption_email" id="adoption_email" class="block p-2 w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Tu email">
      </div>
    </div>
    @else
    <input type="hidden" name="adoption_nin" id="adoption_nin" value="">
    <input type="hidden" name="adoption_email" id="adoption_email" value="">
    @endguest

    <div class="mt-2">
      <label for="adoption_body" class="sr-only">Dejanos un mensaje</label>
      <div>
        <textarea rows="3" name="adoption_body" id="adoption_body" class="block p-4 w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Tu mensaje... (opcional)"></textarea>
      </div>
    </div>
  </div>

  <div class="my-5 flex">
    <p class="text-red-600 dark:text-red-400 font-bold text-md">
      <svg class="w-6 h-6 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" >
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
      </svg>
        Al hacer clic, declaro que se de de baja la búsqueda de {{ $pet->name ?? 'esta mascota' }} con motivo de adopción.
      </p>
  </div>

  <div class="mt-2 flex">
    <div class="flex items-center justify-center w-full">
      <button type="submit" x-data @click.prevent="notifyAdoption()"
        class="dui-btn dui-btn-error dui-btn-sm w-full h-24">
        <svg class="h-10 w-10 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
          <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
        </svg>
        <span class="uppercase text-2xl">Registrar Adopción</span>
      </button>
    </div>
  </div>

</div>

@push('scripts')
<script @cspNonce type="text/javascript">
function notifyAdoption() {
   Swal.fire({
     title: 'Notificar Adopción?',
     text: "Estás por notificar la adopción de esta mascota. ¿Continuar?",
     icon: 'warning',
     showCancelButton: true,
     confirmButtonColor: '#3085d6',
     cancelButtonColor: '#d33',
     confirmButtonText: 'Sí, adoptada!'
   }).then((result) => {
     if (result.isConfirmed) {
       runAdoption();
     }
   });
}

function runAdoption() {
  const adoption_nin = document.getElementById("adoption_nin").value;
  const adoption_email = document.getElementById("adoption_email").value;
  const adoption_body = document.getElementById("adoption_body").value;

  const params = {
    '_token': '{{ csrf_token() }}',
    'adoption_nin': adoption_nin,
    'adoption_email': adoption_email,
    'adoption_body': adoption_body
  };

  fetch('{{ route('pet.adopted.execute', $pet) }}', {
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
          msg || 'No pudimos registrar la adopción.',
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
      'Se registró la adopción.',
      'success'
    );
    document.getElementById("adoption_body").value = '';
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
