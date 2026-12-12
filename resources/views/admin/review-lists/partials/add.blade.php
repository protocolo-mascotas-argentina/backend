@if ($reviewList->isAlive())
    <div id="agregar" class="grid scroll-mt-16 gap-4 lg:grid-cols-2">
        <x-dashboard.panel title="Agregar pares">
            <form method="POST" action="{{ route('admin.review-lists.entries.store') }}" class="flex flex-col gap-3" data-ajax data-reset>
                @csrf
                <input type="hidden" name="review_list" value="{{ $reviewList->ulid }}">
                <x-dashboard.field label="Referencias" name="pairs" hint="Una por línea: MMS 12, MMA 40 o MMN 123 + MMN 345.">
                    <textarea name="pairs" rows="3" required class="dui-textarea dui-textarea-bordered w-full font-mono"
                              placeholder="MMS 12&#10;MMN 123 + MMN 345"></textarea>
                </x-dashboard.field>
                <x-dashboard.field label="Nota para las familias (opcional)" name="note">
                    <input type="text" name="note" maxlength="1000" class="dui-input dui-input-bordered w-full">
                </x-dashboard.field>
                <button type="submit" class="dui-btn dui-btn-primary self-start">Agregar</button>
            </form>
        </x-dashboard.panel>

        <x-dashboard.panel title="Sugeridos" subtitle="Pares de la mascota de la lista que todavía no agregaste">
            <div class="flex flex-col gap-2">
                @forelse ($suggestions as $suggestion)
                    <form method="POST" action="{{ route('admin.review-lists.entries.store') }}" class="flex items-center justify-between gap-2" data-ajax>
                        @csrf
                        <input type="hidden" name="review_list" value="{{ $reviewList->ulid }}">
                        <input type="hidden" name="pair" value="{{ $suggestion->reference() }}">
                        <div class="text-sm">
                            <span class="font-mono font-semibold">{{ $suggestion->reference() }}</span>
                            <span class="text-base-content/60">{{ $suggestion->match }}% · {{ $suggestion->distance ?? '—' }} km</span>
                        </div>
                        <button type="submit" class="dui-btn dui-btn-xs dui-btn-outline">Agregar</button>
                    </form>
                @empty
                    <p class="text-sm text-base-content/60">
                        {{ $reviewList->focus_pet_id ? 'No hay más pares activos para sugerir.' : 'Elegí una mascota para la lista y te sugerimos sus pares.' }}
                    </p>
                @endforelse
            </div>
        </x-dashboard.panel>
    </div>
@endif
