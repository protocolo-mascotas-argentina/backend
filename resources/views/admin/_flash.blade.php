@if (session('status'))
    <div class="dui-alert dui-alert-info">
        <span>{{ session('status') }}</span>
    </div>
@endif

@if (session('success'))
    <div class="dui-alert dui-alert-success">
        <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="dui-alert dui-alert-error">
        <span>{{ session('error') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="dui-alert dui-alert-error">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
