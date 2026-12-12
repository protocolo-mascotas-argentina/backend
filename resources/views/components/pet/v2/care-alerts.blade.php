@foreach($alerts as $alert)
    <x-pet.v2.alert :type="$alert['type']" :title="$alert['title']" :message="$alert['message']">
        @if($alert['reason'])
            <p class="italic">“{{ $alert['reason'] }}”</p>
        @endif
        <a href="#contacto" class="dui-btn dui-btn-sm mt-3 h-auto min-h-0 gap-2 py-2.5 px-4">
            Quiero ayudar
        </a>
    </x-pet.v2.alert>
@endforeach
