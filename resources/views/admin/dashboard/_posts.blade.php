<section class="bg-base-100 text-base-content">
  <div class="py-4 sm:py-2">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
      <h2 class="my-3 text-xl font-semibold leading-6">Mascotas que estoy buscando</h2>
      <ul role="list" class="divide-y divide-base-300">
        @foreach($lostPets as $lostPet)
        <a href="{{ route('pet.profile', $lostPet->petable_id) }}" class="block transition-colors hover:bg-base-200">
        <li class="flex justify-between gap-x-6 py-5">
          <div class="flex min-w-0 gap-x-4">
            <div class="dui-avatar">
              <div class="h-16 w-16 rounded-full ring-4 ring-error">
                <img src="{{ $lostPet->getThumbnailURL() }}" alt="">
              </div>
            </div>
            <div class="min-w-0 flex-auto">
              <p class="text-xl font-semibold leading-6">{{ $lostPet->getPostTitle() }}</p>
              <p class="mt-3 truncate text-md leading-5 text-base-content/70">{{ $lostPet->getStory() }}</p>
            </div>
          </div>
          <div class="hidden shrink-0 sm:flex sm:flex-col sm:items-end sm:gap-1">
            <span class="dui-badge dui-badge-ghost">{{ $lostPet->messages()->count() }} mensajes</span>
            <p class="text-xs leading-5 text-base-content/60">Buscado <time datetime="{{ $lostPet->lost_at }}">{{ $lostPet->lost_at->diffForHumans() }}</time></p>
            <p class="text-xs leading-5 text-base-content/60">Publicado <time datetime="{{ $lostPet->created_at }}">{{ $lostPet->created_at->diffForHumans() }}</time></p>
          </div>
        </li>
        </a>
        @endforeach
      </ul>
    </div>
  </div>
</section>

<section class="bg-base-100 text-base-content">
  <div class="py-4 sm:py-2">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
      <h2 class="my-3 text-xl font-semibold leading-6">Mascotas que reporté encontradas y estoy ayudando con tránsito</h2>
      <ul role="list" class="divide-y divide-base-300">
        @foreach($foundPets as $foundPet)
        <a href="{{ route('pet.profile', $foundPet->petable_id) }}" class="block transition-colors hover:bg-base-200">
        <li class="flex justify-between gap-x-6 py-5">
          <div class="flex min-w-0 gap-x-4">
            <div class="dui-avatar">
              <div class="h-16 w-16 rounded-full ring-4 ring-success">
                <img src="{{ $foundPet->getThumbnailURL() }}" alt="">
              </div>
            </div>
            <div class="min-w-0 flex-auto">
              <p class="text-xl font-semibold leading-6">{{ $foundPet->getPostTitle() }}</p>
              <p class="mt-3 truncate text-md leading-5 text-base-content/70">{{ $foundPet->getStory() }}</p>
            </div>
          </div>
          <div class="hidden shrink-0 sm:flex sm:flex-col sm:items-end sm:gap-1">
            <span class="dui-badge dui-badge-ghost">{{ $foundPet->messages()->count() }} mensajes</span>
            <p class="text-xs leading-5 text-base-content/60">Encontrada <time datetime="{{ $foundPet->found_at }}">{{ $foundPet->found_at->diffForHumans() }}</time></p>
            <p class="text-xs leading-5 text-base-content/60">Publicado <time datetime="{{ $foundPet->created_at }}">{{ $foundPet->created_at->diffForHumans() }}</time></p>
          </div>
        </li>
        </a>
        @endforeach
      </ul>
    </div>
  </div>
</section>

<section class="bg-base-100 text-base-content">
  <div class="py-4 sm:py-2">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
      <h2 class="my-3 text-xl font-semibold leading-6">Mascotas que reporté avistadas</h2>
      <ul role="list" class="divide-y divide-base-300">
        @foreach($seenPets as $seenPet)
        <a href="{{ route('pet.profile', $seenPet->petable_id) }}" class="block transition-colors hover:bg-base-200">
        <li class="flex justify-between gap-x-6 py-5">
          <div class="flex min-w-0 gap-x-4">
            <div class="dui-avatar">
              <div class="h-16 w-16 rounded-full ring-4 ring-info">
                <img src="{{ $seenPet->getThumbnailURL() }}" alt="">
              </div>
            </div>
            <div class="min-w-0 flex-auto">
              <p class="text-xl font-semibold leading-6">{{ $seenPet->getPostTitle() }}</p>
              <p class="mt-3 truncate text-md leading-5 text-base-content/70">{{ $seenPet->getStory() }}</p>
            </div>
          </div>
          <div class="hidden shrink-0 sm:flex sm:flex-col sm:items-end sm:gap-1">
            <span class="dui-badge dui-badge-ghost">{{ $seenPet->messages()->count() }} mensajes</span>
            <p class="text-xs leading-5 text-base-content/60">Avistado <time datetime="{{ $seenPet->seen_at }}">{{ $seenPet->seen_at->diffForHumans() }}</time></p>
            <p class="text-xs leading-5 text-base-content/60">Publicado <time datetime="{{ $seenPet->created_at }}">{{ $seenPet->created_at->diffForHumans() }}</time></p>
          </div>
        </li>
        </a>
        @endforeach
      </ul>
    </div>
  </div>
</section>
