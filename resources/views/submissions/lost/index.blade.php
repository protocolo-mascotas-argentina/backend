@extends('layouts.landing')

@section('content')

@include('landing.header')

<x-submission.result :form-submission="$formSubmission" accent="secondary" cta-label="Ver Publicación">

    <x-slot:afterCta>
        <x-quick-post.published-notice :form-submission="$formSubmission" />

        <x-quick-post.completion-cta :form-submission="$formSubmission" />

        <x-push.opt-in-card context="post-published" class="mx-auto my-4 max-w-2xl" />

        <div class="dui-alert dui-alert-success rounded-2xl text-sm">
            <svg class="h-6 w-6 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
            <span><strong>Tu aviso ya está publicado.</strong> Ya podés compartirlo.</span>
        </div>

        <x-community.join-groups :form-submission="$formSubmission" />

        <x-widgets.whatsapp-alert
            title="Agendá nuestro WhatsApp Oficial"
            text="Te contactaremos por este medio para el seguimiento de tu caso."
        />

        <x-store.calcos-offer context="perdido" />
    </x-slot:afterCta>

    <x-slot:footer>
        <x-donate-cta />
    </x-slot:footer>

</x-submission.result>

@endsection
