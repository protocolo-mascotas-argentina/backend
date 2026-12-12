<a href="{{ $article->link() }}"
   target="_blank"
   rel="noopener"
   {{ $attributes->merge(['class' => 'group inline-flex items-center gap-1.5 rounded-full border border-base-300 bg-base-100 px-3 py-1 text-xs font-medium text-base-content/80 shadow-sm transition-colors hover:border-primary']) }}>
    <span aria-hidden="true">{{ $article->emoji() }}</span>
    <span>{{ $article->isInterview() ? 'Entrevista en' : 'Nota en' }} <span class="font-semibold text-base-content">{{ $article->outlet }}</span></span>
    <svg class="h-3.5 w-3.5 text-primary transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
    </svg>
</a>
