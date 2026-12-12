@props([
    'label',
    'note' => 'Publicar es sin cargo.',
    'noteClass' => 'text-green-700 dark:text-green-400',
])

{{--
    One line of context at the top of a posting wizard: who is publishing, what
    is about to be published, and what it costs. It replaces the three stacked
    alert boxes that used to say those three things separately.

    Publishing a case is free and says so; the IDM is a paid document and
    overrides the note, because promising "sin cargo" on a form that ends in a
    checkout is the kind of small lie that costs trust.
--}}
<div class="mb-6 flex flex-wrap items-center gap-x-2 gap-y-1 border-b border-gray-100 pb-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
    @auth
        <span>Publicás como <span class="font-semibold text-gray-900 dark:text-white">{{ auth()->user()->name }}</span></span>
        <span aria-hidden="true" class="text-gray-300 dark:text-gray-600">·</span>
    @endauth

    <span class="font-medium text-gray-700 dark:text-gray-200">{{ $label }}</span>
    <span aria-hidden="true" class="text-gray-300 dark:text-gray-600">·</span>
    <span class="font-medium {{ $noteClass }}">{{ $note }}</span>
</div>
