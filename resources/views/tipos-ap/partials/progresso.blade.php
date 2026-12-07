{{-- alocados de total, com barra; "faltam" quando ainda há APs sem prédio --}}
@php($pct = $total ? round($alocados / $total * 100) : 0)
<div class="d-flex justify-content-between small">
    <span><strong>{{ $alocados }}</strong> de {{ $total }}</span>
    @if($total)
        <span class="{{ $alocados >= $total ? 'text-success' : 'text-muted' }}">
            {{ $alocados >= $total ? 'todos' : 'faltam ' . ($total - $alocados) }} · {{ $pct }}%
        </span>
    @endif
</div>
<div class="progress" style="height: 6px;">
    <div class="progress-bar {{ $alocados >= $total && $total ? 'bg-success' : '' }}" style="width: {{ $pct }}%"></div>
</div>
