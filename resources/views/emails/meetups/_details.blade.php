<table class="details" role="presentation">
    <tr>
        <td class="label">Charla</td>
        <td>{{ $meetup->title }}</td>
    </tr>
    <tr>
        <td class="label">Cuándo</td>
        <td>{{ $meetup->scheduleLabel() }}</td>
    </tr>
    <tr>
        <td class="label">Modalidad</td>
        <td>{{ $meetup->modality->label() }}</td>
    </tr>
    @if ($meetup->modality->hasVenue())
        <tr>
            <td class="label">Dónde</td>
            <td>
                {{ $meetup->venueLabel() }}
                @if ($meetup->maps_url)
                    <br><a href="{{ $meetup->maps_url }}">Ver en el mapa</a>
                @endif
            </td>
        </tr>
    @endif
    @if ($meetup->modality->isOnline())
        <tr>
            <td class="label">Link de la llamada</td>
            <td>
                @if ($meetup->virtual_url)
                    <a href="{{ $meetup->virtual_url }}">{{ $meetup->virtual_url }}</a>
                @else
                    Se comparte en el grupo de WhatsApp.
                @endif
            </td>
        </tr>
    @endif
</table>
