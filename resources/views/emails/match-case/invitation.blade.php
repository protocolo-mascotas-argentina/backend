@extends('emails.match-case._layout')

@section('title', 'Posible coincidencia con tu publicación')
@section('heading', 'Encontramos una posible coincidencia')
@section('cta', 'Revisar la coincidencia')

@section('content')
    <p>Hola {{ $participant->displayName() }},</p>

    <p>
        Nuestro sistema de comparación —y la comunidad que revisa las coincidencias— marcaron
        estas dos publicaciones como parecidas. Queremos que las mires vos, que sos quien mejor
        conoce a la mascota.
    </p>

    <table class="pets">
        <tr>
            <td>
                <div class="label">Publicación de mascota perdida</div>
                <div class="name">{{ $matchCase->lostPet?->pet_name ?? 'Sin nombre' }}</div>
                <div>Perdida el {{ $matchCase->lostPet?->lost_at?->format('d/m/Y') }}</div>
            </td>
            <td>
                <div class="label">Publicación de mascota encontrada</div>
                <div class="name">{{ $matchCase->foundPet?->pet_name ?? 'Sin nombre' }}</div>
                <div>Encontrada el {{ $matchCase->foundPet?->found_at?->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    @include('emails.match-case._contacts')

    <p>
        Escribile o llamala directamente: no hace falta esperar a nadie. En la página del caso vas a
        poder <strong>descartarla</strong> si claramente no es tu mascota, pedir
        <strong>verificar</strong> mientras lo confirman, o <strong>confirmar</strong> si estás segura
        o seguro de que es la misma mascota.
    </p>

    <p class="note">
        Si no respondés, te vamos a recordar una vez más y el caso se cierra solo a los
        {{ $expiryDays }} días.
    </p>
@endsection
