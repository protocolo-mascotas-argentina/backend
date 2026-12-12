@extends('layouts.bare')

@push('head')
    <meta name="robots" content="noindex, nofollow">
    <style @cspNonce>
        @page { size: A4; margin: 8mm; }
        html, body { background: #fff; color: #111827; }
        .briefing-sheet { width: 194mm; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .briefing-page { height: 281mm; }
        .briefing-card { height: 53.6mm; break-inside: avoid; }
        @media screen {
            .briefing-page { box-shadow: 0 0 0 8mm #fff, 0 0 0 calc(8mm + 1px) #d1d5db; margin: 8mm 0 16mm; }
        }
        @media print {
            .briefing-page { break-after: page; }
            .briefing-page:last-child { break-after: auto; }
        }
    </style>
@endpush

@section('content')
    <div class="min-h-screen bg-gray-100 print:bg-white">
        <div class="briefing-sheet mx-auto flex flex-col gap-4 py-6 print:py-0">
            <div class="flex flex-col gap-3 rounded-lg border border-gray-300 bg-white p-4 text-sm print:hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 class="text-lg font-bold">Informe de casos</h1>
                        <p class="text-gray-600">{{ $entries->count() }} {{ $entries->count() === 1 ? 'caso' : 'casos' }} · {{ $entries->chunk(5)->count() }} {{ $entries->chunk(5)->count() === 1 ? 'hoja' : 'hojas' }} A4</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.case-briefing.create', ['casos' => $cases]) }}" class="rounded border border-gray-300 bg-white px-3 py-1.5 font-medium hover:bg-gray-100">Editar lista</a>
                        <button type="button" data-print class="rounded bg-gray-900 px-3 py-1.5 font-medium text-white hover:bg-gray-700">Imprimir</button>
                    </div>
                </div>

                @if ($missing !== [])
                    <p class="text-amber-800">No encontramos: {{ implode(', ', $missing) }}.</p>
                @endif
                @if ($unrecognized !== [])
                    <p class="text-amber-800">No son referencias de mascota y quedaron afuera: {{ implode(', ', $unrecognized) }}.</p>
                @endif
                @if ($skipped > 0)
                    <p class="text-amber-800">El informe toma hasta {{ $maxCases }} casos: quedaron afuera {{ $skipped }}.</p>
                @endif
            </div>

            @forelse ($entries->chunk(5) as $page)
                <section class="briefing-page flex flex-col gap-[1.5mm] bg-white">
                    <header class="flex h-[4mm] items-end justify-between border-b border-gray-300 text-[7pt] text-gray-500">
                        <span><strong class="text-gray-700">Misión Mascota</strong> · Informe de casos · {{ $generatedAt->format('d/m/Y H:i') }}</span>
                        <span>Hoja {{ $loop->iteration }} de {{ $loop->count }}</span>
                    </header>

                    @foreach ($page as $entry)
                        <article class="briefing-card flex flex-col overflow-hidden rounded-[1mm] border border-gray-400 text-[8pt] leading-[1.3]"
                                 data-pet-id="{{ $entry->pet->id }}">
                            <div class="flex h-[6.5mm] shrink-0 items-center gap-[2.5mm] border-b border-gray-300 bg-gray-100 px-[2.5mm]">
                                <span class="text-[10pt] font-bold tabular-nums">{{ $entry->reference() }}</span>
                                <span class="truncate text-[10pt] font-semibold">{{ $entry->name() }}</span>
                                <span class="text-gray-600">{{ $entry->kindLabel() }}</span>
                                <span class="rounded-[0.8mm] px-[1.5mm] py-[0.3mm] text-[6.5pt] font-bold uppercase tracking-wide {{ $entry->isActive() ? 'bg-gray-900 text-white' : 'border border-gray-600 text-gray-700' }}">{{ $entry->statusLabel() }}</span>
                                @if ($entry->hasExpired())
                                    <span class="rounded-[0.8mm] border border-gray-900 px-[1.5mm] py-[0.3mm] text-[6.5pt] font-bold uppercase tracking-wide">Vencido</span>
                                @endif
                                <span class="ml-auto shrink-0 text-gray-700">
                                    {{ $entry->occurredLabel() }} {{ $entry->occurredAt()?->format('d/m/Y') ?? 'S/D' }}
                                    @if ($entry->daysSinceOccurred() !== null)
                                        · <strong class="text-gray-900">hace {{ $entry->daysSinceOccurred() }} d</strong>
                                    @endif
                                </span>
                            </div>

                            <div class="flex min-h-0 flex-1 gap-[2.5mm] p-[2mm]">
                                @if ($entry->thumbnailUrl)
                                    <img src="{{ $entry->thumbnailUrl }}" alt="Foto de {{ $entry->name() }}" class="h-[41mm] w-[33mm] shrink-0 rounded-[0.8mm] object-cover">
                                @else
                                    <div class="flex h-[41mm] w-[33mm] shrink-0 items-center justify-center rounded-[0.8mm] border border-dashed border-gray-300 text-gray-400">Sin foto</div>
                                @endif

                                <div class="flex min-w-0 flex-1 flex-col gap-[1.2mm]">
                                    <dl class="grid grid-cols-[15mm_1fr] gap-x-[1.5mm] gap-y-[0.3mm]">
                                        <dt class="text-gray-500">Rasgos</dt>
                                        <dd class="truncate">{{ $entry->description() }}</dd>
                                        <dt class="text-gray-500">Zona</dt>
                                        <dd class="truncate">{{ $entry->place() }}</dd>
                                        <dt class="text-gray-500">Contacto</dt>
                                        <dd class="truncate">{{ $entry->contactName() ?? 'S/D' }}@if ($entry->contactPhone()) · <span class="tabular-nums">{{ $entry->contactPhone() }}</span>@endif</dd>
                                        <dt class="text-gray-500">Publicado</dt>
                                        <dd class="truncate">
                                            {{ $entry->publishedAt()?->format('d/m/Y') ?? 'S/D' }}
                                            @if ($entry->expiryLabel())
                                                · <span class="{{ $entry->hasExpired() ? 'font-semibold' : '' }}">{{ $entry->expiryLabel() }}</span>
                                            @endif
                                        </dd>
                                        @if ($entry->extras() !== [])
                                            <dt class="text-gray-500">Extras</dt>
                                            <dd class="truncate">{{ implode(' · ', $entry->extras()) }}</dd>
                                        @endif
                                    </dl>

                                    <div class="min-h-0 flex-1 border-t border-gray-200 pt-[1mm]">
                                        <p class="line-clamp-6 text-gray-800">
                                            <span class="font-semibold text-gray-500">Historia:</span>
                                            {{ $entry->story() ?? 'Sin relato.' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex w-[52mm] shrink-0 flex-col gap-[1.2mm] border-l border-gray-300 pl-[2.5mm]">
                                    <div class="grid grid-cols-3 divide-x divide-gray-300 rounded-[0.8mm] border border-gray-300 text-center">
                                        <div class="py-[0.6mm]">
                                            <div class="text-[11pt] font-bold leading-none tabular-nums">{{ $entry->similarsCount }}</div>
                                            <div class="text-[6pt] uppercase tracking-wide text-gray-500">Similares</div>
                                        </div>
                                        <div class="py-[0.6mm]">
                                            <div class="text-[11pt] font-bold leading-none tabular-nums">{{ $entry->sightingsCount }}</div>
                                            <div class="text-[6pt] uppercase tracking-wide text-gray-500">Avistajes</div>
                                        </div>
                                        <div class="py-[0.6mm]">
                                            <div class="text-[11pt] font-bold leading-none tabular-nums">{{ $entry->openMatchCasesCount() }}</div>
                                            <div class="text-[6pt] uppercase tracking-wide text-gray-500">Coincid.</div>
                                        </div>
                                    </div>

                                    <dl class="grid grid-cols-[13mm_1fr] gap-x-[1.5mm] gap-y-[0.3mm]">
                                        <dt class="text-gray-500">Chequeo</dt>
                                        <dd class="truncate">{{ $entry->checkinLabel() ?? 'Nunca enviado' }}</dd>
                                        @if ($entry->daysSinceOwnerActivity() !== null)
                                            <dt class="text-gray-500">Familia</dt>
                                            <dd class="truncate">Última señal hace {{ $entry->daysSinceOwnerActivity() }} d</dd>
                                        @endif
                                        @foreach ($entry->matchCases->take(2) as $matchCase)
                                            <dt class="text-gray-500">{{ $loop->first ? 'Coincid.' : '' }}</dt>
                                            <dd class="truncate"><strong class="tabular-nums">{{ $matchCase->reference() }}</strong> {{ $matchCase->state->label() }}</dd>
                                        @endforeach
                                        @if ($entry->matchCases->count() > 2)
                                            <dt></dt>
                                            <dd class="text-gray-500">y {{ $entry->matchCases->count() - 2 }} más</dd>
                                        @endif
                                    </dl>

                                    @if ($entry->lastComment)
                                        <p class="line-clamp-2 border-t border-gray-200 pt-[1mm] text-gray-700">
                                            <span class="font-semibold text-gray-500">Comentario {{ $entry->lastCommentAt?->format('d/m') }}:</span> {{ $entry->lastComment }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </section>
            @empty
                <p class="text-center text-gray-600">Ninguna de las referencias corresponde a un caso existente.</p>
            @endforelse
        </div>
    </div>
@endsection
