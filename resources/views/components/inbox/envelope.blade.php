<a href="{{ route('inbox.index') }}"
   x-data="{ unread: {{ $unread }} }"
   @inbox-unread.window="unread = $event.detail"
   data-inbox-envelope
   @if ($variant === 'menu')
       {{ $attributes->class(['flex items-center justify-between gap-2']) }}
   @else
       {{ $attributes->class(['relative inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-base-content/70 transition hover:bg-base-200 hover:text-base-content focus:outline-none focus:ring-2 focus:ring-orange-500']) }}
       :aria-label="unread > 0 ? `Mensajes, ${unread} sin leer` : 'Mensajes'"
       aria-label="{{ $unread > 0 ? "Mensajes, {$unread} sin leer" : 'Mensajes' }}"
   @endif
>
    @if ($variant === 'menu')
        <span>Mensajes</span>
        <span x-show="unread > 0"
              @class(['flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1.5 text-xs font-bold leading-none text-white', 'hidden' => $unread === 0])
              :class="{ 'hidden': unread === 0 }"
              x-text="unread > 9 ? '9+' : unread">{{ $unread > 9 ? '9+' : $unread }}</span>
    @else
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
        </svg>

        <span x-show="unread > 0"
              @class(['absolute right-1.5 top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-base-100', 'hidden' => $unread === 0])
              :class="{ 'hidden': unread === 0 }"
              data-inbox-unread
              x-text="unread > 9 ? '9+' : unread">{{ $unread > 9 ? '9+' : $unread }}</span>
    @endif
</a>
