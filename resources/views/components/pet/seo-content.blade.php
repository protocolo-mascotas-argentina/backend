@props(['post'])

@if ($post && $post->hasSeoContent() && count($sections = $post->seoBodySections()))
    <section id="descripcion" data-nav="Descripción" aria-label="Descripción del caso"
        class="post-card dui-card border border-base-300 bg-base-100 p-6">
        <div class="flex flex-col gap-5">
            @foreach ($sections as $section)
                <div class="flex flex-col gap-1">
                    @if ($section['heading'] !== '')
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-base-content/60">
                            {{ $section['heading'] }}
                        </h2>
                    @endif
                    <p class="text-base leading-relaxed text-base-content/90">
                        {{ $section['text'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>
@endif
