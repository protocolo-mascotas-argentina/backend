@extends('layouts.dashboard')

@section('title', 'Preguntas frecuentes - Misión Mascota')

@section('heading', 'Preguntas frecuentes')
@section('subheading', 'Las respuestas que ve el público, en el orden en que se muestran')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="grid flex-1 grid-cols-1 gap-4 sm:grid-cols-3">
            <x-dashboard.stat
                label="Preguntas"
                :value="number_format($stats['total'])"
                hint="Cargadas en total"
                icon="book"
                tone="primary" />

            <x-dashboard.stat
                label="Visibles"
                :value="number_format($stats['visible'])"
                hint="Se muestran en el sitio"
                icon="eye"
                tone="success" />

            <x-dashboard.stat
                label="Ocultas"
                :value="number_format($stats['hidden'])"
                hint="Guardadas sin publicar"
                icon="warning"
                tone="secondary" />
        </div>
    </div>

    <div>
        <a href="{{ route('admin.faqs.create') }}" class="dui-btn dui-btn-primary dui-btn-sm">Nueva pregunta</a>
    </div>

    @if ($faqs->isEmpty())
        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <x-dashboard.empty
                icon="book"
                title="No hay preguntas frecuentes"
                description="Empezá creando la primera pregunta.">
                <a href="{{ route('admin.faqs.create') }}" class="dui-btn dui-btn-primary dui-btn-sm">Nueva pregunta</a>
            </x-dashboard.empty>
        </div>
    @else
        <div class="dui-card border border-base-300 bg-base-100 shadow-sm" x-data="faqReorder">
            <ul class="divide-y divide-base-300" x-ref="list">
                @foreach ($faqs as $faq)
                    <li class="flex items-center justify-between gap-4 px-4 py-4 sm:px-5" data-id="{{ $faq->id }}">
                        <div class="flex min-w-0 flex-1 items-center gap-4">
                            <button type="button" class="cursor-move text-base-content/40 hover:text-base-content"
                                    aria-label="Reordenar">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16" />
                                </svg>
                            </button>

                            <div class="min-w-0">
                                <div class="flex items-center gap-3">
                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">#{{ $faq->position }}</span>
                                    <h3 class="truncate text-sm font-medium">{{ $faq->question }}</h3>
                                </div>

                                <p class="mt-1">
                                    @if ($faq->display_front)
                                        <span class="dui-badge dui-badge-success dui-badge-sm">Visible</span>
                                    @else
                                        <span class="dui-badge dui-badge-ghost dui-badge-sm">Oculta</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <a href="{{ route('admin.faqs.edit', $faq) }}" class="dui-btn dui-btn-ghost dui-btn-sm">Editar</a>

                            <form action="{{ route('admin.faqs.destroy', $faq) }}" method="POST"
                                  data-confirm="¿Seguro que querés eliminar esta pregunta frecuente?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-sm text-error">Eliminar</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>

            <form method="POST" action="{{ route('admin.faqs.reorder') }}" x-ref="form"
                  class="flex justify-end border-t border-base-300 px-4 py-3 sm:px-5">
                @csrf
                <button type="button" class="dui-btn dui-btn-primary dui-btn-sm" @click="saveOrder">Guardar orden</button>
            </form>
        </div>
    @endif
@endsection

@push('scripts')
    <script @cspNonce src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
    <script @cspNonce>
        document.addEventListener('alpine:init', () => {
            Alpine.data('faqReorder', () => ({
                init() {
                    Sortable.create(this.$refs.list, {
                        animation: 150,
                        handle: '.cursor-move',
                        ghostClass: 'opacity-50',
                        dataIdAttr: 'data-id',
                    });
                },

                saveOrder() {
                    const form = this.$refs.form;

                    form.querySelectorAll('input[name^="faqs["]').forEach((input) => input.remove());

                    Array.from(this.$refs.list.children).forEach((item, index) => {
                        form.append(this.hidden(`faqs[${index}][id]`, item.dataset.id));
                        form.append(this.hidden(`faqs[${index}][position]`, index + 1));
                    });

                    form.submit();
                },

                hidden(name, value) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value;

                    return input;
                },
            }));
        });
    </script>
@endpush
