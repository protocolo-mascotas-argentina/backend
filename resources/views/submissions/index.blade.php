@extends('layouts.landing')

@push('styles')
@endpush

@section('content')

@include('landing.header')

<div class="bg-white dark:bg-gray-900 dark:text-white py-24 sm:py-32">
  <div class="mx-auto max-w-7xl md:px-6 lg:px-8">
    <div class="mx-auto max-w-2xl text-center">
      <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:bg-gray-900 dark:text-white sm:text-4xl">Solicitudes Recibidas</h2>
      <p class="mt-2 text-lg leading-8 text-gray-600 dark:bg-gray-900 dark:text-white">Aquí se listan las solicitudes de mascotas perdidas y encontradas que están siendo buscadas a través de MisiónMascota.org en Argentina.</p>
      <p class="mt-2 text-sm leading-8 text-gray-600 dark:bg-gray-900 dark:text-white">Esta lista sólo muestra los reportes recientemente recibidos. El proceso de búsqueda se realiza de manera automática y continua sobre la base de datos existente, una vez procesada la solicitud.</p>
    </div>
    <div class="mx-auto mt-16 grid max-w-2xl grid-cols-1 gap-x-8 gap-y-20 lg:mx-0 lg:max-w-none lg:grid-cols-3">

        @foreach($formSubmissions as $formSubmission)
          <x-article-card
            id="{{ $formSubmission->id }}"
            event_id="{{ $formSubmission->event_id }}"
            type="{{ $formSubmission->type }}"
            title="{{ $formSubmission->fromPayload('pet_name') }}"
            created_at="{{ $formSubmission->created_at }}"
            thumbnail="{{ $formSubmission->getThumbnailURL() }}"
            story="{{ $formSubmission->getStory() }}"
            area="{{ $formSubmission->getArea() }}"
            similarUrl="{{ $formSubmission->getSimilarURL() }}"
            facebookURL="{{ $formSubmission->getFacebookURL() }}"
            instagramURL="{{ $formSubmission->getInstagramURL() }}"
            otherURL="{{ $formSubmission->getOtherURL() }}"
            petId="{{ $formSubmission->getPetId() }}"
            internal_comments="{{ $formSubmission->fromPayload('internal_comments') }}"
            />
        @endforeach

    </div>

    <div class="my-8">
    {{ $formSubmissions->links() }}
    </div>

  </div>
</div>
@endsection
