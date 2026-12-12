@extends('layouts.admin')

@push('header')
<style @cspNonce>
@media print {
    @page { size: A4 portrait; margin: 1cm; }

    .pet-entry {
        page-break-inside: avoid;
        border: 1px dashed #ccc;
        padding: 0.75rem;
        margin-bottom: 0.75rem;
        display: flex;
        gap: 0.75rem;
        flex-direction: row;
        align-items: flex-start;
    }

    img {
        width: 50px !important;
        height: 50px !important;
        object-fit: cover;
        border-radius: 4px;
        border: 1px solid #ccc;
    }

    body {
        font-size: 12px;
        font-family: sans-serif;
        padding: 1rem;
    }
}
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto p-6 bg-white rounded-2xl shadow">
    <h2 class="text-xl font-semibold leading-tight">🐾 Reportes de Mascotas</h2>

    {{-- Filtros y selección --}}
    <div class="flex justify-between items-center mb-4">
        <div class="flex flex-wrap gap-2">
            @php
                $presets = ['last_cut' => 'Ultimo Corte', 'last_cut_prev' => 'Ultimo Corte Previa', 'today' => 'Hoy', 'this_week' => 'Esta Semana', 'last_month' => 'Mes Pasado'];
                $types = ['all' => 'Todas', 'lost' => 'Perdidas', 'found' => 'Encontradas', 'reunited' => 'Reencuentros'];
            @endphp

            @foreach($presets as $key => $label)
                <a href="{{ route('reports.index', array_merge(request()->all(), ['preset' => $key])) }}"
                   class="px-3 py-1 rounded-full border {{ $filters->preset === $key ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-800' }}">
                    {{ $label }}
                </a>
            @endforeach

            <span class="ml-4 text-gray-600">Tipo:</span>

            @foreach($types as $key => $label)
                <a href="{{ route('reports.index', array_merge(request()->all(), ['type' => $key === 'all' ? null : $key])) }}"
                   class="px-3 py-1 rounded-full border {{ $filters->type === $key || ($key === 'all' && $filters->type === null) ? 'bg-green-600 text-white' : 'bg-gray-100 text-gray-800' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <button x-data @click="printVirtualCart()" class="dui-btn dui-btn-neutral dui-btn-sm print:hidden">
            🖨️ Imprimir selección
        </button>
    </div>

    {{-- Listado general con botones de selección --}}
    <div id="report-list" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($pets as $pet)
            @include('admin.reports.partials._pet-card', ['pet' => $pet])
        @endforeach
    </div>

    <hr class="my-6 border-t" />

    {{-- Área de impresión personalizada --}}
    <div class="flex justify-between items-center mb-2">
        <h3 class="text-lg font-semibold">🖨️ Vista previa del reporte</h3>
        <button x-data @click="clearCartStorage()" class="text-sm text-red-600 hover:underline">🧹 Vaciar</button>
    </div>
    <div id="print-cart" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4"></div>
</div>
@endsection

@push('scripts')
<script @cspNonce>
    function syncCartToStorage() {
        const cart = document.getElementById('print-cart');
        const clone = cart.cloneNode(true);

        // ❌ Eliminar botones de quitar antes de guardar
        clone.querySelectorAll('.remove-from-cart').forEach(btn => btn.remove());

        localStorage.setItem('printCartHtml', clone.innerHTML);
    }

    function restoreCartFromStorage() {
        const cart = document.getElementById('print-cart');
        const saved = localStorage.getItem('printCartHtml');
        if (!saved) return;

        cart.innerHTML = saved;

        cart.querySelectorAll('.pet-entry').forEach(entry => {
            const petId = entry.dataset.petId;

            if (!entry.querySelector('.remove-from-cart')) {
                const removeBtn = document.createElement("button");
                removeBtn.textContent = "❌ Quitar";
                removeBtn.className = "remove-from-cart bg-red-600 text-white text-xs px-2 py-1 rounded mt-2 print:hidden";
                removeBtn.onclick = () => {
                    entry.remove();

                    // Restaurar botón original
                    const originBtn = document.querySelector(`[data-pet-id='${petId}'] .add-to-print`);
                    if (originBtn) {
                        originBtn.textContent = '➕ Añadir a impresión';
                        originBtn.classList.remove('bg-red-600');
                        originBtn.classList.add('bg-blue-600');
                    }

                    syncCartToStorage();
                };

                entry.appendChild(removeBtn);
            }
        });
    }

    function clearCartStorage() {
        document.getElementById('print-cart').innerHTML = '';
        localStorage.removeItem('printCartHtml');
    }

    document.addEventListener("DOMContentLoaded", () => {
        const printCart = document.getElementById("print-cart");
        restoreCartFromStorage();

        document.querySelectorAll(".add-to-print").forEach(button => {
            button.addEventListener("click", () => {
                const petEntry = button.closest(".pet-entry");
                const petId = petEntry.dataset.petId;

                const alreadyAdded = printCart.querySelector(`[data-pet-id='${petId}']`);
                if (alreadyAdded) {
                    alreadyAdded.remove();
                    button.textContent = '➕ Añadir a impresión';
                    button.classList.remove('bg-red-600');
                    button.classList.add('bg-blue-600');
                    syncCartToStorage();
                    return;
                }

                const clone = petEntry.cloneNode(true);
                clone.setAttribute('contenteditable', 'true');
                clone.dataset.petId = petId;

                const removeBtn = document.createElement("button");
                removeBtn.textContent = "❌ Quitar";
                removeBtn.className = "bg-red-600 text-white text-xs px-2 py-1 rounded mt-2 print:hidden";
                removeBtn.onclick = () => {
                    clone.remove();
                    button.textContent = '➕ Añadir a impresión';
                    button.classList.remove('bg-red-600');
                    button.classList.add('bg-blue-600');
                    syncCartToStorage();
                };

                clone.querySelector('.add-to-print')?.remove();
                clone.appendChild(removeBtn);
                printCart.appendChild(clone);

                button.textContent = '🗑️ Quitar';
                button.classList.remove('bg-blue-600');
                button.classList.add('bg-red-600');

                syncCartToStorage();
            });
        });
    });

    function printVirtualCart() {
        const section = document.getElementById("print-cart");
        if (!section.children.length) {
            alert("No hay elementos seleccionados.");
            return;
        }

        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
        <html>
        <head>
            <title>Impresión personalizada</title>
            <style @cspNonce>
                body {
                    font-family: sans-serif;
                    font-size: 11px;
                    padding: 1rem;
                }
                .pet-entry {
                    display: flex;
                    gap: 0.75rem;
                    align-items: flex-start;
                    border: 1px dashed #999;
                    border-radius: 6px;
                    padding: 0.75rem;
                    margin-bottom: 1rem;
                    page-break-inside: avoid;
                }
                .pet-entry img {
                    width: 50px;
                    height: 50px;
                    object-fit: cover;
                    border-radius: 4px;
                    border: 1px solid #aaa;
                    margin-top: 2px;
                }
                .pet-entry button {
                    display: none !important; /* Ocultar botones al imprimir */
                }
            </style>
        </head>
        <body>
            ${section.innerHTML}
        </body>
        </html>
        `);
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
        printWindow.close();
    }
</script>
@endpush
