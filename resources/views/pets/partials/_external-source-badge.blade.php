{{-- Badge shown on posts imported from an external network (e.g. Instagram)
     or pushed by a partner platform. Expects $pet (App\Models\Pet). Renders
     nothing for internal posts. --}}
@if($pet->partnerCase())
    <div class="inline-flex items-center gap-1.5" data-partner-source>
        <span class="inline-flex items-center gap-1 rounded-full border border-sky-300 bg-sky-100 px-2 py-0.5 text-xs font-semibold text-sky-800 dark:border-sky-700 dark:bg-sky-900/70 dark:text-sky-200">
            Fuente: {{ $pet->partnerCase()->partner->name }}
        </span>
        <a href="{{ $pet->partnerCase()->origin_url }}" target="_blank" rel="noopener nofollow"
           class="text-xs font-medium text-sky-700 underline hover:no-underline dark:text-sky-300">
            Ver en origen
        </a>
    </div>
@elseif($pet->isExternal())
    <div class="inline-flex items-center gap-1.5">
        <span class="inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-full
            bg-purple-100 dark:bg-purple-900/70 text-purple-800 dark:text-purple-200
            border border-purple-300 dark:border-purple-700">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 01-1.38-.9 3.7 3.7 0 01-.9-1.38c-.16-.42-.36-1.06-.41-2.23C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.36 2.23-.41C8.42 2.17 8.8 2.16 12 2.16M12 0C8.74 0 8.33.01 7.05.07 5.78.13 4.9.33 4.14.63c-.79.3-1.46.72-2.12 1.38A5.86 5.86 0 00.63 4.14c-.3.76-.5 1.64-.56 2.9C.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.06 1.27.26 2.15.56 2.91.3.79.72 1.46 1.38 2.12.66.66 1.33 1.08 2.12 1.38.76.3 1.64.5 2.91.56C8.33 23.99 8.74 24 12 24s3.67-.01 4.95-.07c1.27-.06 2.15-.26 2.91-.56.79-.3 1.46-.72 2.12-1.38.66-.66 1.08-1.33 1.38-2.12.3-.76.5-1.64.56-2.91.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.06-1.27-.26-2.15-.56-2.91a5.86 5.86 0 00-1.38-2.12A5.86 5.86 0 0019.86.63c-.76-.3-1.64-.5-2.91-.56C15.67.01 15.26 0 12 0zm0 5.84A6.16 6.16 0 105.84 12 6.16 6.16 0 0012 5.84zm0 10.16A4 4 0 118 12a4 4 0 014 4zm6.4-10.4a1.44 1.44 0 11-1.44-1.44 1.44 1.44 0 011.44 1.44z"/>
            </svg>
            {{ __('Instagram') }}
        </span>
        @if($pet->externalPost?->original_url)
            <a href="{{ $pet->externalPost->original_url }}" target="_blank" rel="noopener nofollow"
               class="text-xs font-medium text-purple-700 dark:text-purple-300 underline hover:no-underline">
                {{ __('Ver original') }}
            </a>
        @endif
    </div>
@endif
