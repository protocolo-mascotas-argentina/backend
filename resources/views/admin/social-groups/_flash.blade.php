@if (session('success'))
    <div class="dui-alert dui-alert-success mb-6">
        <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="dui-alert dui-alert-error mb-6">
        <span>{{ session('error') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="dui-alert dui-alert-error mb-6">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
