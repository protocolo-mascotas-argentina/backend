{{-- Required credit (ANEXO-LICENCIA.md, clause 1.2): keep the name and the link. --}}
<span {{ $attributes }}>
    Funciona con
    <a href="https://github.com/protocolo-mascotas-argentina/backend" target="_blank" rel="noopener" class="dui-link dui-link-hover">Misión Mascota</a>,
    software libre (AGPL-3.0)
    @if (config('biz.source_code_url'))
        · <a href="{{ config('biz.source_code_url') }}" target="_blank" rel="noopener" class="dui-link dui-link-hover">código fuente</a>
    @endif
</span>
