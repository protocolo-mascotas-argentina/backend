<form method="POST" action="{{ route('admin.review-lists.store-for-pet', $pet) }}" {{ $attributes }}>
    @csrf
    <button type="submit" class="dui-btn dui-btn-sm dui-btn-primary"
            title="Crea una lista con la configuración por defecto y suma los pares con votos a favor">
        Crear lista rápida
        <span class="dui-badge dui-badge-sm">{{ trans_choice('{0} sin pares votados|{1} 1 par votado|[2,*] :count pares votados', $endorsedCount) }}</span>
    </button>
</form>
