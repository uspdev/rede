{{-- Cabeçalho da página pública de um relatório de obra (dentro de plantas.public_show) --}}
<style>
    .ro-topo { background: linear-gradient(135deg, #0f3b66 0%, #1d6fb8 100%); color: #fff; border-radius: 10px; padding: 18px 22px; margin-bottom: 14px; box-shadow: 0 4px 14px rgba(15,59,102,.25); }
    .ro-topo h1 { font-size: 1.5rem; margin: 0 0 4px; font-weight: 700; }
    .ro-topo .meta { opacity: .9; font-size: 14px; }
    .ro-topo .desc { background: rgba(255,255,255,.12); border-radius: 8px; padding: 10px 14px; margin-top: 12px; white-space: pre-line; font-size: 14px; line-height: 1.5; }
    .ro-topo .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
    .ro-topo .chip { background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.25); border-radius: 999px; padding: 3px 12px; font-size: 13px; }
    .ro-topo .chip strong { font-size: 15px; }
</style>
@if(!$relatorio->ativo)
    <div class="alert alert-warning py-2"><i class="fas fa-eye-slash"></i> Este relatório está <strong>desativado</strong>: só administradores conseguem abri-lo.</div>
@endif
<div class="ro-topo">
    <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap: 10px;">
        <div>
            <div class="meta text-uppercase small" style="letter-spacing: .06em;"><i class="fas fa-hard-hat"></i> Relatório de obra</div>
            <h1>{{ $relatorio->titulo }}</h1>
            <div class="meta">
                <i class="fas fa-building"></i> {{ $planta->predio?->nome }} · <i class="fas fa-map"></i> {{ $planta->name }}
                @if($relatorio->empresa) · <i class="fas fa-briefcase"></i> {{ $relatorio->empresa }}@endif
                · atualizado em {{ $relatorio->updated_at?->format('d/m/Y') }}
            </div>
        </div>
        @can('admin')
            <a href="{{ route('relatorios-obra.edit', $relatorio) }}" class="btn btn-light btn-sm"><i class="fas fa-pen"></i> Editar relatório</a>
        @endcan
    </div>
    @if($relatorio->descricao)
        <div class="desc">{{ $relatorio->descricao }}</div>
    @endif
    <div class="chips">
        <span class="chip"><strong>{{ $relatorio->salas->count() }}</strong> sala(s)</span>
        <span class="chip"><strong>{{ $markers->count() }}</strong> ponto(s) de rede</span>
        @foreach($percursos->groupBy('tipo') as $tipo => $g)
            <span class="chip"><strong>{{ $g->count() }}</strong> {{ mb_strtolower(\App\Models\PlantaPercurso::TIPOS[$tipo]['nome'] ?? $tipo) }}(s)@if($planta->temEscala()) · ≈ {{ number_format($g->sum(fn ($p) => $planta->comprimentoMetros($p->pontos ?? []) ?? 0), 1, ',', '.') }} m @endif</span>
        @endforeach
        @if($markers->sum('tamanho') > 0)
            <span class="chip">cabeamento: <strong>{{ number_format($markers->sum('tamanho'), 1, ',', '.') }} m</strong></span>
        @endif
    </div>
</div>
