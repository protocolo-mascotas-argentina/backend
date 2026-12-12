@extends('layouts.dashboard')

@section('title', 'Revisión de fotos - Misión Mascota')

@section('content')
    @include('admin._flash')

    <div class="flex flex-col gap-1">
        <h1 class="text-xl font-bold sm:text-2xl">Revisión de fotos</h1>
        <p class="max-w-3xl text-sm text-base-content/70">
            Cada imagen que sube una familia entra acá sin revisar. Decidí qué muestra y quién puede verla: las que
            tienen personas, teléfonos o direcciones dejan de ser públicas y salen del disco público en el momento.
        </p>
    </div>

    <x-dashboard.panel class="overflow-hidden">
        <div class="flex flex-col gap-4">
            <div class="-mx-4 overflow-x-auto px-4 sm:-mx-5 sm:px-5">
                <div role="tablist" class="dui-tabs dui-tabs-boxed w-max">
                    @foreach (['sin-clasificar' => 'Sin revisar', 'familia' => 'Familia', 'restringidas' => 'Restringidas', 'todas' => 'Todas'] as $value => $label)
                        <a role="tab"
                           href="{{ route('admin.media-review.index', ['estado' => $value]) }}"
                           class="dui-tab {{ $currentState === $value ? 'dui-tab-active' : '' }}">
                            {{ $label }}
                            <span class="ml-1 text-xs opacity-60">{{ $counts[$value] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            @if (count($items) === 0)
                <p class="py-10 text-center text-sm text-base-content/60">No queda nada por revisar acá.</p>
            @else
                <form method="POST"
                      action="{{ route('admin.media-review.update') }}"
                      x-data="{ selected: [] }"
                      class="flex flex-col gap-4">
                    @csrf

                    <div class="sticky top-0 z-10 flex flex-col gap-2 rounded-xl border border-base-300 bg-base-100/95 p-3 backdrop-blur sm:flex-row sm:items-center">
                        <span class="text-sm font-semibold">
                            <span x-text="selected.length"></span> seleccionadas
                        </span>

                        <label for="bulk-category" class="sr-only">Qué muestran</label>
                        <select id="bulk-category" name="category" class="dui-select dui-select-bordered dui-select-sm w-full sm:w-auto">
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}">{{ $category->label() }}</option>
                            @endforeach
                        </select>

                        <label for="bulk-visibility" class="sr-only">Quién puede verlas</label>
                        <select id="bulk-visibility" name="visibility" class="dui-select dui-select-bordered dui-select-sm w-full sm:w-auto">
                            @foreach ($visibilities as $visibility)
                                <option value="{{ $visibility->value }}">{{ $visibility->label() }}</option>
                            @endforeach
                        </select>

                        <button type="submit"
                                class="dui-btn dui-btn-sm dui-btn-primary"
                                x-bind:disabled="selected.length === 0">
                            Aplicar a la selección
                        </button>

                        <button type="button"
                                class="dui-btn dui-btn-sm dui-btn-ghost"
                                @click="selected = selected.length ? [] : Array.from($el.closest('form').querySelectorAll('input[name=\'media_ids[]\']')).map((input) => input.value)">
                            Marcar / desmarcar todo
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach ($items as $item)
                            <label class="flex cursor-pointer flex-col gap-2 rounded-xl border border-base-300 p-3 transition hover:border-primary"
                                   :class="selected.includes('{{ $item['id'] }}') ? 'border-primary ring-1 ring-primary' : ''">
                                <div class="flex items-start gap-2">
                                    <input type="checkbox"
                                           name="media_ids[]"
                                           value="{{ $item['id'] }}"
                                           x-model="selected"
                                           class="dui-checkbox dui-checkbox-sm mt-1">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold">
                                            {{ $item['pet']?->name ?: 'Sin nombre' }}
                                        </p>
                                        <p class="truncate text-xs text-base-content/60">
                                            {{ $item['pet']?->reference() ?: '—' }} · {{ $item['uploadedAt']?->diffForHumans() }}
                                        </p>
                                    </div>
                                </div>

                                <img src="{{ $item['thumb'] }}"
                                     alt="Foto {{ $item['id'] }}"
                                     loading="lazy"
                                     class="h-40 w-full rounded-lg object-cover">

                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="dui-badge dui-badge-sm {{ $item['classification']->visibility->badgeClass() }}">
                                        {{ $item['classification']->visibility->label() }}
                                    </span>
                                    <span class="dui-badge dui-badge-sm dui-badge-ghost">
                                        {{ $item['classification']->category->shortLabel() }}
                                    </span>
                                    @if (! $item['classification']->isReviewed())
                                        <span class="dui-badge dui-badge-sm dui-badge-outline">Sin revisar</span>
                                    @endif
                                </div>

                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-base-content/60">{{ $item['slot'] ?: 'sin ángulo' }}</span>
                                    @if ($item['petUrl'])
                                        <a href="{{ $item['petUrl'] }}" target="_blank" rel="noopener"
                                           class="link link-primary">Ver publicación</a>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                </form>

                <div>{{ $media->links() }}</div>
            @endif
        </div>
    </x-dashboard.panel>
@endsection
