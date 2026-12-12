<div class="py-2">
  <h2 class="text-xl font-bold mb-4 text-gray-900 dark:text-gray-100">Reportar Fallecimiento</h2>
  <p class="text-md mb-4 text-gray-900 dark:text-gray-100">Si la mascota fue hallada sin vida, por favor completá este formulario para notificar el caso y dar de baja la búsqueda.</p>
  <div>
    @guest
    <div class="mt-2">
      <label for="deceased_nin" class="block text-sm font-medium text-gray-700 dark:text-gray-300">DNI</label>
      <div class="mt-1">
        <input type="text" name="deceased_nin" id="deceased_nin" class="block p-2 w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Tu DNI">
      </div>
    </div>
    <div class="mt-2">
      <label for="deceased_email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
      <div class="mt-1">
        <input type="email" name="deceased_email" id="deceased_email" class="block p-2 w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Tu email">
      </div>
    </div>
    @else
    <input type="hidden" name="deceased_nin" id="deceased_nin" value="">
    <input type="hidden" name="deceased_email" id="deceased_email" value="">
    @endguest

    <div class="mt-2">
      <label for="deceased_body" class="sr-only">Dejanos un mensaje</label>
      <div>
        <textarea rows="3" name="deceased_body" id="deceased_body" class="block p-4 w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Tu mensaje..."></textarea>
      </div>
    </div>
  </div>

  <div class="my-5 flex">
    <p class="text-red-600 dark:text-red-400 font-bold text-md">
      <svg class="w-6 h-6 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" >
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
      </svg>
        Al hacer clic, declaro que la información que proporciono sobre {{ $pet->name ?? 'esta mascota' }} está verificada y es verídica.
      </p>
  </div>

  <div class="mt-2 flex">
    <div class="flex items-center justify-center w-full">
      <button type="submit" x-data @click.prevent="deceasedPost()"
        class="dui-btn dui-btn-neutral dui-btn-sm w-full h-24">
        <svg class="h-10 w-10 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
          <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <span class="uppercase text-2xl">Avisar Fallecimiento</span>
      </button>
    </div>
  </div>

</div>

@push('scripts')
<script @cspNonce type="text/javascript">
function deceasedPost() {
   Swal.fire({
     title: 'Notificar fallecimiento?',
     text: "Estás por notificar el fallecimiento de esta mascota. ¿Continuar?",
     icon: 'warning',
     showCancelButton: true,
     confirmButtonColor: '#3085d6',
     cancelButtonColor: '#d33',
     confirmButtonText: 'Sí, confirmo.'
   }).then((result) => {
     if (result.isConfirmed) {
       runDeceased();
     }
   });
}

function runDeceased() {
  const deceased_nin = document.getElementById("deceased_nin").value;
  const deceased_email = document.getElementById("deceased_email").value;
  const deceased_body = document.getElementById("deceased_body").value;

  const params = {
    '_token': '{{ csrf_token() }}',
    'deceased_nin': deceased_nin,
    'deceased_email': deceased_email,
    'deceased_body': deceased_body
  };

  fetch('{{ route('pet.deceased.execute', $pet) }}', {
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
          msg || 'No pudimos actualizar la publicación.',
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
      'Sentimos mucho la pérdida.',
      'info'
    );
    document.getElementById("deceased_body").value = '';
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
