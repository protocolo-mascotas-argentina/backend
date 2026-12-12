@extends('layouts.landing')

@section('title', 'Sobre nosotros - Misión Mascota')

@section('content')

@include('landing.header')

<div class="bg-white py-8 sm:py-16">
  <div class="mx-auto max-w-7xl px-6 lg:px-8">
    <div class="mx-auto grid max-w-2xl grid-cols-1 items-start gap-x-8 gap-y-16 sm:gap-y-24 lg:mx-0 lg:max-w-none lg:grid-cols-2">
      <div class="lg:pr-4">
        <div class="relative overflow-hidden rounded-3xl bg-gray-900 px-6 pb-9 pt-64 shadow-2xl sm:px-12 lg:max-w-lg lg:px-8 lg:pb-8 xl:px-10 xl:pb-10">
          <img class="absolute inset-0 h-full w-full object-cover" src="{{ asset('/storage/site/about.jpg') }}" alt="Equipo de Misión Mascota">
          <div class="absolute inset-0 bg-gray-900 mix-blend-screen"></div>
          <div class="absolute left-1/2 top-1/2 -ml-16 -translate-x-1/2 -translate-y-1/2 transform-gpu blur-3xl" aria-hidden="true">
            <div class="aspect-[1097/845] w-[68.5625rem] bg-gradient-to-tr from-[#b88a37] to-[#817764] opacity-40" style="clip-path: polygon(74.1% 44.1%, 100% 61.6%, 97.5% 26.9%, 85.5% 0.1%, 80.7% 2%, 72.5% 32.5%, 60.2% 62.4%, 52.4% 68.1%, 47.5% 58.3%, 45.2% 34.5%, 27.5% 76.7%, 0.1% 64.9%, 17.9% 100%, 27.6% 76.8%, 76.1% 97.7%, 74.1% 44.1%)"></div>
          </div>
          <figure class="relative isolate">
            <img src="{{ asset('/storage/site/thumb-300x300.jpg') }}" alt="Logo Misión Mascota" class="h-16 w-auto rounded-full">
            <blockquote class="mt-6 text-xl font-semibold leading-8 text-white">
              <p>“ Para todas las mascotas que buscan regresar a casa y volver a sentir el amor de su familia. ”</p>
            </blockquote>
            <figcaption class="mt-6 text-sm leading-6 text-gray-300"><strong class="font-semibold text-white">Amor.</strong>. Misión Mascota.</figcaption>
          </figure>
        </div>
      </div>
      <div>
        <div class="text-base leading-7 text-gray-700 lg:max-w-lg">
          <p class="text-base font-semibold leading-7 text-red-600">Misión Mascota Argentina</p>
          <h1 class="mt-2 text-pretty text-4xl font-semibold tracking-tight text-gray-900 sm:text-5xl">Hola!</h1>
          <div class="max-w-xl">
            <p class="mt-6">Soy Ariel.</p>
            <p class="mt-6">A comienzos de 2024 decidí darle forma a este proyecto que venía dando vueltas en mi cabeza desde hace varios años. Quería crear un espacio donde el proceso de encontrar a una mascota perdida fuera más eficiente, menos angustiante, y más esperanzador.</p>
            <p class="mt-6">Así nació Misión Mascota: un lugar centralizado donde todos podamos buscar y encontrar a nuestras mascotas de una manera más fácil y organizada. El 1 de enero de 2024, comencé a trabajar en el código, y con la ayuda de Claudia P. y voluntarios que colaboraron en su momento con lo que fue RedMascotera, empezamos a sumar casos a Misión Mascota. Hoy las familias ya lo hacen por su propia cuenta sin intermediarios.</p>
            <p class="mt-6">Gracias a esa colaboración, fuimos creando una comunidad que se apoya mutuamente. Hoy me hace muy feliz poder aportar un granito de esperanza a muchas familias, y aún más felicidad me da saber que gracias a este esfuerzo hay animalitos que encuentran alivio al regresar a sus hogares. Las historias de reencuentro nos recuerdan por qué vale la pena este proyecto.</p>
            <p class="mt-6">Si te gusta esta iniciativa, te invito a compartirla con tus amigos y familiares. Además, si sos rescatista o administrás grupos de búsqueda, podés pedir un acceso especial a nuestras herramientas. ¡Toda ayuda suma!</p>
            <p class="mt-6">¡Gracias por tu interés en lograr un mundo más respetuoso con nuestras mascotas!</p>
          </div>
        </div>
        <dl class="mt-10 grid grid-cols-2 gap-8 border-t border-gray-900/10 pt-10 sm:grid-cols-4">
          <div>
            <dt class="text-sm font-semibold leading-6 text-gray-600">Desde</dt>
            <dd class="mt-2 text-3xl font-bold leading-10 tracking-tight text-gray-900">2024</dd>
          </div>
          <div>
            <dt class="text-sm font-semibold leading-6 text-gray-600">Región</dt>
            <dd class="mt-2 text-3xl font-bold leading-10 tracking-tight text-gray-900">Argentina</dd>
          </div>
        </dl>
      </div>
    </div>
  </div>
</div>
@endsection
