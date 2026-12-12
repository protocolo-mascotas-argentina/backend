@extends('layouts.landing')

@push('styles')
@endpush

@section('content')

@include('landing.header')
<main class="bg-white px-4 pb-2 pt-2 sm:px-6 sm:pt-2 lg:px-8 lg:py-8">
  <div class="mx-auto max-w-3xl">
    <div class="max-w-xl">
      <h1 class="text-base font-medium text-indigo-600">Lo estamos revisando!</h1>
      <p class="mt-2 text-5xl font-bold tracking-tight">Recibimos tu pedido</p>
      <p class="mt-2 text-base text-gray-600">Recibimos tu pedido de IDM en Misión Mascota. ¿Y ahora qué? Te pedimos que leas atentamente todas las instrucciones más abajo.</p>
    </div>

    <section aria-labelledby="order-heading" class="mt-10">
      <h2 id="order-heading" class="sr-only">Tu mascota</h2>

      <img src="{{ $formSubmission->getThumbnailURL() }}" alt="" class="aspect-[1/1] w-full rounded-2xl bg-gray-100 object-contain sm:aspect-[1/1] lg:aspect-[1/1]">

      @if(in_array($formSubmission->type, [\App\Utils\Enums\FormType::CREDENTIAL_DOG->value, \App\Utils\Enums\FormType::CREDENTIAL_CAT->value]))
        @include('submissions.credential.complete._instructions-credential')
      @endif

      <div id="processing-container" class="my-8 flex flex-col items-center justify-center">
          <p class="text-red-500 text-2xl font-bold text-center mb-4">
              Estamos procesando tu solicitud, esperá unos segundos...
          </p>
          <div class="flex justify-center">
              <svg class="animate-spin h-16 w-16 text-gray-900" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
              </svg>
          </div>
      </div>

      <div class="my-6">
          <button id="pet-profile-button"
                  class="w-full text-center rounded-md px-3.5 py-6 text-2xl font-semibold text-white shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600
                         bg-indigo-600 hover:bg-indigo-500 cursor-pointer
                         disabled:bg-gray-400 disabled:text-gray-200 disabled:cursor-not-allowed"
                  disabled>
              Ver Publicación de Mascota
          </button>
      </div>

      <div id="share-url-container" class="text-center my-4 text-lg font-semibold text-indigo-600 hidden"></div>

      <x-donate-cta />

      <dl class="mt-12 text-sm font-medium">
        <dt class="text-gray-900">Código de Seguimiento</dt>
        <dd class="mt-2 text-indigo-600">
          <span class="text-lg bg-gray-100 rounded rounded-md p-2">{{ $formSubmission->event_id }}</span>
        </dd>
      </dl>
      <dl class="my-4 text-sm font-medium">
        <dt class="text-gray-900">Número de Solicitud</dt>
        <dd class="mt-2 text-indigo-600">
          <span class="text-lg bg-gray-100 rounded rounded-md p-2">{{ $formSubmission->id }}</span>
        </dd>
      </dl>

    </section>
  </div>
</main>
@endsection

@push('scripts')
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function () {
    const button = document.getElementById('pet-profile-button');
    const processingContainer = document.getElementById('processing-container');
    const formSubmissionId = "{{ $formSubmission->id }}";
    const shareUrlContainer = document.getElementById('share-url-container');

    function checkPetProfileStatus() {
        fetch(`/api/submissions/check-status/${formSubmissionId}`)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'ready') {
                    button.disabled = false;
                    button.addEventListener('click', () => {
                        window.location.href = data.pet_url;
                    });
                    processingContainer.classList.add('hidden');
                    shareUrlContainer.innerHTML = `Compartí este enlace en las redes: <pre class="monospace">${data.pet_url}</pre>`;
                    shareUrlContainer.classList.remove('hidden');
                } else {
                    console.log('Post not ready yet');
                    setTimeout(checkPetProfileStatus, 5000);
                }
            })
            .catch(error => console.error('Error:', error));
    }

    checkPetProfileStatus();
});
</script>
@endpush
