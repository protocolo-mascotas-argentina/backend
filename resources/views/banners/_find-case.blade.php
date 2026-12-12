<div class="bg-gray-100 dark:bg-gray-800 py-16 sm:py-24 lg:py-32 transition-colors duration-300">
  <div class="mx-auto max-w-7xl grid grid-cols-1 gap-10 px-6 lg:grid-cols-12 lg:gap-8 lg:px-8">
    <div class="max-w-xl lg:col-span-7">
        <h2 class="text-3xl text-gray-900 dark:text-white sm:text-4xl font-semibold tracking-tight">Buscar aviso de mascota por número de caso</h2>
        <p class="max-w-md text-sm text-gray-500 dark:text-gray-400 lg:col-span-7 mt-4">Si conocés el número de caso ingresalo para ir directo a su ficha.</p>
    </div>

    <form id="pet-search-form" class="w-full max-w-md lg:col-span-5 lg:pt-2" data-pet-route="{{ route('pet.profile', ['pet' => 'PET_ID']) }}">
      <div class="flex gap-x-4">
        <div class="relative flex items-stretch flex-grow focus-within:z-10">
          <span class="inline-flex items-center px-3 rounded-l-md border border-r-0 border-gray-300 dark:border-gray-700 bg-gray-100 dark:bg-gray-900 text-gray-600 dark:text-gray-300 text-xl font-bold transition-colors duration-300">
            MMN
          </span>
          <input id="case-number" name="pet" type="number" min="1" max="9999" maxlength="4" required
                 inputmode="numeric" pattern="[0-9]*"
                 data-digits="4"
                 class="block w-full rounded-none rounded-r-md border border-gray-200 dark:border-gray-700 px-3 py-2 text-gray-900 dark:text-white bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-500 focus:border-orange-500 dark:focus:border-orange-400 focus:ring-orange-500 dark:focus:ring-orange-400 sm:text-2xl monospace transition-colors duration-300" placeholder="Nro de caso" aria-describedby="case-number-description">
        </div>
        <button type="submit" class="flex-none rounded-md bg-gradient-to-r from-orange-500 to-orange-600 dark:from-orange-600 dark:to-orange-700 px-3.5 py-2.5 text-2xl font-semibold text-white shadow-sm hover:shadow-lg hover:scale-105 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600 transition-all duration-300">Abrir</button>
      </div>
      <p id="case-number-description" class="text-sm text-gray-400 dark:text-gray-500 mt-2">Ingresa el número de caso para ir directo a la ficha.</p>
      <p class="mt-4 text-sm leading-6 text-red-600 dark:text-red-400" id="error-message" style="display: none;">Por favor, ingrese un número de caso válido.</p>
    </form>
  </div>
</div>

@once
  @push('scripts')
  <script @cspNonce>
    let lastFetchTime = 0;

    document.getElementById('pet-search-form').addEventListener('submit', async function(event) {
      event.preventDefault();

      const caseNumber = document.getElementById('case-number').value;
      const errorMessage = document.getElementById('error-message');
      const petRouteTemplate = document.getElementById('pet-search-form').getAttribute('data-pet-route');
      const currentTime = Date.now();

      if (currentTime - lastFetchTime < 11000) {
        errorMessage.textContent = 'Debes esperar 10 segundos antes de hacer otra consulta.';
        errorMessage.style.display = 'block';
        return;
      }

      if (!caseNumber || caseNumber <= 0 || caseNumber > 9999) {
        errorMessage.textContent = 'Por favor, ingrese un número de caso válido (1-9999).';
        errorMessage.style.display = 'block';
        return;
      }

      errorMessage.style.display = 'none';

      const petRoute = petRouteTemplate.replace('PET_ID', caseNumber);

      try {
        const response = await fetch(petRoute, {
          method: 'HEAD'
        });

        if (response.ok) {
          window.location.href = petRoute;
        } else {
          lastFetchTime = currentTime;
          errorMessage.textContent = 'No encontré la ficha para el número de caso ingresado.';
          errorMessage.style.display = 'block';
        }
      } catch (error) {
        errorMessage.textContent = 'Hubo un error al buscar la ficha. Intentalo nuevamente.';
        errorMessage.style.display = 'block';
      }
    });
  </script>
  @endpush
@endonce
