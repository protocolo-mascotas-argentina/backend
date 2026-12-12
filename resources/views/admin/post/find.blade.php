@extends('layouts.landing')

@section('title', 'Buscar Publicación')

@push('head')
<script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
@endpush

@section('content')

@include('landing.header')

<form id="findPostForm" method="get" action="{{ route('find-post.execute') }}">
@csrf

<div class="flex bg-gray-100">
    <div class="m-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4">

        @include('_validation-errors')

        <div>
            <div class="mt-5 mb-10 bg-white rounded-lg shadow">

            <div class="bg-white px-6 py-24 sm:py-8 lg:px-8">
              <div class="mx-auto max-w-2xl text-center">
                <p class="text-base font-semibold leading-7 text-black">Buscador de Publicación</p>
                <h2 class="mt-2 text-4xl font-bold tracking-tight text-blue-600 sm:text-6xl">Buscar Publicación</h2>
                <p class="mt-6 text-lg leading-8 text-gray-600">Con esta herramienta podés encontrar una publicación consultando por su código.</p>
              </div>
            </div>

                <div class="px-5 pb-5">

                    <x-info-paragraph>
                        Busco publicación...
                    </x-info-paragraph>

                    <x-input id="token" label="Código" name="token" placeholder="00000000-XX-AAAAAAAAAAAAAAAAAAAA" default="{{ old('token') }}" />

                </div>

                <hr class="mt-4">
                <div class="p-3">
                    <p class="text-gray-800"></p>
                    <div id="validationErrors" class="hidden text-red-500"></div>
                </div>
                <div class="flex flex-row-reverse p-3">
                    <div class="flex-initial">
                        <button id="submitForm" type="submit" class="rounded-md border border-2 border-gray-900 hover:border-blue-700 flex items-center text-3xl px-5 py-2.5 font-bold tracking-wide text-black capitalize rounded-md  hover:bg-blue-200 hover:fill-current hover:text-blue-600 focus:outline-none transition duration-300 transform active:scale-95 ease-in-out">
                            <svg class="w-8 h-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                            </svg>
                            <span class="pl-2 mx-1">Buscar</span>
                        </button>
                    </div>
                </div>
            </div>
{{--
            <div class="mt-5 bg-white shadow cursor-pointer rounded-xl">
                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden">
                        <ul>
                            <li class="text-xs text-gray-600 uppercase ">Receiver</li>
                            <li>Max Mustermann</li>
                            <li>Musterstrasse 1</li>
                            <li>4020 Linz</li>
                        </ul>
                    </div>
                    <div class="flex-1 py-5 pl-1 overflow-hidden">
                        <ul>
                            <li class="text-xs text-gray-600 uppercase">Sender</li>
                            <li>Rick Astley</li>
                            <li>Rickrolled 11</li>
                            <li>1000 Vienna</li>
                        </ul>
                    </div>
                    <div class="flex-none pt-2.5 pr-2.5 pl-1">
                        <button type="button" class="px-2 py-2 font-medium tracking-wide text-black capitalize transition duration-300 ease-in-out transform rounded-xl hover:bg-gray-300 focus:outline-none active:scale-95">
                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 0 24 24" width="24px" fill="#000000">
                                <path d="M0 0h24v24H0V0z" fill="none"></path>
                                <path d="M5 18.08V19h.92l9.06-9.06-.92-.92z" opacity=".3"></path>
                                <path d="M20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.2-.2-.45-.29-.71-.29s-.51.1-.7.29l-1.83 1.83 3.75 3.75 1.83-1.83zM3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM5.92 19H5v-.92l9.06-9.06.92.92L5.92 19z"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
--}}
        </div>
    </div>
</div>
</form>
@endsection
