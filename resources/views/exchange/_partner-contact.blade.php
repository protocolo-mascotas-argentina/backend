{{-- Contact block of a found case a partner platform pushed to us. Expects
     $partnerCase (App\Models\ExchangeInboundCase). Its finder is reached on
     the partner's site only: no messages, no contact details here. --}}
<div class="rounded-xl border border-info/40 bg-info/5 p-4" data-partner-contact>
    <p class="text-sm">
        Este caso lo publica <strong>{{ $partnerCase->partner->name }}</strong>.
        Si es tu mascota o sabés de quién es, comunicate con quien la encontró desde esa plataforma.
    </p>
    <a href="{{ $partnerCase->origin_url }}" target="_blank" rel="noopener nofollow" class="dui-btn dui-btn-info dui-btn-sm mt-3">
        Ver el caso en {{ $partnerCase->partner->name }}
    </a>
</div>
