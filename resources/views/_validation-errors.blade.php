@if ($errors->any())
    <div class="mt-5 bg-red-100 border-l-4 border-red-500 text-red-700 p-4">
        <p class="font-bold">Por favor revisa los siguientes errores:</p>
        <ul class="list-disc list-inside">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
