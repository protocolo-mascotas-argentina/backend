@props(['formIds' => []])

@once
@push('scripts')
<script @cspNonce>
  (function() {
    let mmnLastFetchTime = 0;
    const formIds = @json($formIds);

    // Delegated so forms rendered later (e.g. teleported by Alpine) are handled too
    document.addEventListener('submit', async function(event) {
      const config = formIds.find(candidate => candidate.formId === event.target.id);
      if (!config) {
        return;
      }
      event.preventDefault();
      await handleMmnSearch(config.inputId, config.errorId, config.formId);
    });

    async function handleMmnSearch(inputId, errorId, formId) {
      const caseNumber = document.getElementById(inputId).value;
      const errorMessage = document.getElementById(errorId);
      const form = document.getElementById(formId);
      const petRouteTemplate = form?.getAttribute('data-pet-route');
      const currentTime = Date.now();

      if (currentTime - mmnLastFetchTime < 11000) {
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
          mmnLastFetchTime = currentTime;
          errorMessage.textContent = 'No encontré la ficha para el número de caso ingresado.';
          errorMessage.style.display = 'block';
        }
      } catch (error) {
        errorMessage.textContent = 'Hubo un error al buscar la ficha. Intentalo nuevamente.';
        errorMessage.style.display = 'block';
      }
    }
  })();
</script>
@endpush
@endonce
