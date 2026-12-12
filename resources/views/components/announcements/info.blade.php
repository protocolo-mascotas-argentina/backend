<div class="rounded-md bg-blue-50 dark:bg-blue-900/30 border-2 border-blue-500 dark:border-blue-600 p-4">
  <div class="flex">
    <div class="flex-shrink-0">
      <!-- Heroicon name: solid/information-circle -->
      <svg class="h-8 w-8 text-blue-400 dark:text-blue-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
      </svg>
    </div>
    <div class="ml-3 flex-2 gap-4 md:flex md:justify-between overflow-auto">
      <p class="text-xl text-blue-700 dark:text-blue-200">{{ $slot }}</p>
      @if(isset($attributes['link']))
      <p class="mt-3 text-xl md:mt-0 md:ml-6">
        <a href="{{ $attributes['link'] }}" class="whitespace-nowrap text-blue-700 dark:text-blue-300 hover:text-blue-600 dark:hover:text-blue-400">Details <span aria-hidden="true">&rarr;</span></a>
      </p>
      @endif
    </div>
  </div>
</div>
