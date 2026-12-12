@extends('layouts.landing')

@section('title', 'Comparar Formularios')

@push('head')
<style @cspNonce>
    table {
        width: 100%;
        border-collapse: collapse;
    }
    table, th, td {
        border: 1px solid black;
    }
    th, td {
        padding: 8px;
        text-align: left;
    }
    th {
        background-color: #f2f2f2;
    }
    .highlight {
        background-color: #ffcccc; /* Light red background for highlighting */
    }
</style>
@endpush

@section('content')
@include('landing.header')
<div class="mx-auto p-10 bg-white">
    <table id="comparisonTable">
        <thead>
            <tr>
                <th>Key</th>
                <th>Form 1 Value</th>
                <th>Form 2 Value</th>
            </tr>
        </thead>
        <tbody>
            {{-- Assuming both arrays have the same keys and structure --}}
            @foreach($formSubmission1 as $key => $value)
            <tr>
                <td>{{ $key }}</td>
                <td>{{ json_encode($value) }}</td>
                <td>{{ array_key_exists($key, $formSubmission2) ? json_encode($formSubmission2[$key]) : 'N/A' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function () {
    const table = document.getElementById('comparisonTable');
    const rows = table.querySelectorAll('tbody tr');

    rows.forEach(row => {
        const form1Value = row.cells[1].textContent;
        const form2Value = row.cells[2].textContent;

        if (form1Value !== form2Value) {
            row.classList.add('highlight');
        }
    });
});
</script>
@endpush
