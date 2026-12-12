{!! 'MISIÓN MASCOTA · ARCHIVOS PARA IMPRENTA' !!}
{!! $package->code() !!}

Emitido a: {!! $package->holder_label !!}
Fecha de emisión: {!! $package->created_at->format('d/m/Y') !!}
Verificación: {!! $verifyUrl !!}

CONTENIDO
@foreach($files as $name => $sha256)
- {!! $name !!}
@endforeach
- instrucciones-imprenta.pdf (ficha técnica e instrucciones para la imprenta)
- SHA256SUMS.txt (huella SHA-256 de cada archivo)

CÓMO USARLO
1. Entregá esta carpeta completa a la imprenta o al diseñador gráfico.
2. La imprenta sigue instrucciones-imprenta.pdf: medidas, sangrado, material y acabado.
3. Para comprobar los archivos: sha256sum -c SHA256SUMS.txt

CONDICIONES
Los archivos son para difundir Misión Mascota: no se venden, no se modifican
y no se comparten fuera de la imprenta que los imprime.
