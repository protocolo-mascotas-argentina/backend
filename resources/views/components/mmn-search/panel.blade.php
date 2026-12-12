@props([
    'formId' => 'panel-mmn-search-form',
    'inputId' => 'panel-mmn-case-number',
    'errorId' => 'panel-mmn-error-message',
])

<div class="dui-dropdown static sm:relative">
    <label tabindex="0" class="dui-btn dui-btn-ghost dui-btn-sm flex-nowrap gap-2" aria-label="Buscar por número de caso">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
        <span class="hidden font-semibold sm:inline">MMN</span>
    </label>

    <div tabindex="0"
         class="dui-dropdown-content inset-x-3 top-full z-40 mt-2 w-auto rounded-box border border-base-300 bg-base-100 p-4 shadow-lg sm:inset-x-auto sm:right-0 sm:w-80">
        <h3 class="text-sm font-semibold">Buscar por número de caso</h3>

        <form id="{{ $formId }}" class="mt-3 flex flex-col gap-2" data-pet-route="{{ route('pet.profile', ['pet' => 'PET_ID']) }}">
            <div class="flex gap-2">
                <div class="dui-join flex-1">
                    <span class="dui-join-item flex items-center border border-base-300 bg-base-200 px-2.5 text-sm font-bold text-base-content/60">
                        MMN
                    </span>
                    <input id="{{ $inputId }}" name="pet" type="number" min="1" max="9999" maxlength="4" required
                           inputmode="numeric" pattern="[0-9]*"
                           data-digits="4"
                           class="dui-input dui-input-bordered dui-input-sm dui-join-item w-full min-w-0"
                           placeholder="Ej: 1234">
                </div>
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm flex-none">Ir</button>
            </div>

            <p id="{{ $errorId }}" class="text-xs text-error" style="display: none;">Error al buscar.</p>
            <p class="text-xs text-base-content/60">Ingresá el número de caso (MMN) para ir directo a la ficha.</p>
        </form>
    </div>
</div>
