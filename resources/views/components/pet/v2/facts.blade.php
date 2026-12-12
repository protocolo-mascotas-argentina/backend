<section id="caracteristicas" data-nav="Características" class="post-card dui-card border border-base-300 bg-base-100 p-4">
    <x-pet.v2.heading title="Características" />

    <dl class="mt-4 flex flex-wrap gap-2">
        @foreach($chips as $chip)
            <div class="rounded-xl bg-base-200 px-3 py-2">
                <dt class="text-[11px] uppercase tracking-wide text-base-content/50">{{ $chip['label'] }}</dt>
                <dd class="text-sm font-semibold text-base-content">
                    {{ $chip['value'] }}
                    @if($chip['note'])
                        <span class="ml-1 text-[11px] font-medium text-base-content/60">({{ $chip['note'] }})</span>
                    @endif
                </dd>
                @if($chip['warning'])
                    <p class="mt-1 rounded bg-error/10 px-1.5 py-0.5 text-[10px] text-error">{{ $chip['warning'] }}</p>
                @endif
            </div>
        @endforeach
    </dl>

    @if($collarLabel)
        <p class="mt-3 flex flex-wrap items-center gap-2 text-sm text-base-content/80">
            <span>{{ $collarIcon }}</span>
            <span>{{ $collarLabel }}</span>
            @if($collarSwatch)
                <span class="inline-block h-4 w-4 rounded-full border border-base-300" style="background-color: {{ $collarSwatch }}" title="Color del collar"></span>
            @elseif($collarColorText)
                <span>{{ $collarColorText }}</span>
            @endif
            @if($collarDescription)
                <span>· {{ $collarDescription }}</span>
            @endif
            @if($hidesAccessoryDetails)
                <span class="text-base-content/60">· detalles reservados para verificar al dueño</span>
            @endif
        </p>
    @endif

    @if($idtagDescription)
        <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-base-content/80">
            <span>🔖</span>
            <span>Chapita: {{ $idtagDescription }}</span>
        </p>
    @endif

    @if($seesPrivateAccessories && ($collarDescription || $collarSwatch || $collarColorText || $idtagDescription))
        <p class="mt-2 text-xs text-base-content/60">🔒 Color y descripción del collar, chapita y accesorios: solo los ven vos y moderación.</p>
    @endif

    @if($showsClaimCheck)
        <div class="dui-alert dui-alert-warning mt-3 text-sm">
            <span>Antes de entregar, pedile a quien reclama que describa el collar y la chapita, y comparalo con estos datos. No se los muestres vos primero.</span>
        </div>
    @endif

    @if(filled($pet->description) || filled($postModel->getStory()) || filled($postModel->additional_notes))
        <div class="mt-4 space-y-3 border-t border-base-300 pt-4">
            @if(filled($pet->description))
                <p class="whitespace-pre-line text-sm leading-relaxed text-base-content/80">{{ $pet->description }}</p>
            @endif
            @if(filled($postModel->getStory()))
                <p class="whitespace-pre-line text-sm leading-relaxed text-base-content/80">{{ $postModel->getStory() }}</p>
            @endif
            @if(filled($postModel->additional_notes))
                <p class="whitespace-pre-line text-sm leading-relaxed text-base-content/70">{{ $postModel->additional_notes }}</p>
            @endif
        </div>
    @endif

    @if(count($tags) || $canEditTags)
        <div class="mt-4 border-t border-base-300 pt-4">
            <p class="text-[11px] uppercase tracking-wide text-base-content/50">Etiquetas</p>

            @if($canEditTags)
                <x-pet.v2.tag-editor :pet="$pet" :tags="$tags" :suggestions="$tagSuggestions" />
            @else
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach($tags as $tag)
                        <span class="dui-badge dui-badge-secondary dui-badge-outline font-medium">{{ $tag }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</section>
