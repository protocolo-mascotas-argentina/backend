@switch($collar)
@case(\App\Utils\Enums\Collar::YES->value)
<div class="text-green-500 bg-green-100 font-bold text-2xl py-4 text-center rounded-2xl">
    <svg class="w-8 h-8 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
    </svg>
    {{ $label }}
</div>
    @if($collarDescription)
    <span class="inline-flex items-center gap-x-3 rounded-full bg-gray-50 px-4 py-4 text-sm font-medium text-gray-500 w-full mt-2">
      @if($collarColor)
      <svg class="h-8 w-8 fill-current" style="color: {{ $collarColor }}" viewBox="0 0 6 6" aria-hidden="true">
        <circle cx="3" cy="3" r="3" />
      </svg>
      @endif
      {{ $collarDescription }}
    </span>
    @endif
@break
@case(\App\Utils\Enums\Collar::NO->value)
<div class="text-red-500 bg-red-100 font-bold text-2xl py-4 text-center rounded-2xl">
    <svg class="w-8 h-8 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
    </svg>
    {{ $label }}
</div>
@break
@default
<div class="text-yellow-500 bg-yellow-100 font-bold text-2xl py-4 text-center rounded-2xl">
    <svg class="w-8 h-8 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z"/></svg>
    Indeterminado
</div>
@break
@endswitch
