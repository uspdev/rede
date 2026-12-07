@extends('main')

@section('content')
@php
    $alocados = $equipamentos->filter->ap;
    $faltando = $equipamentos->reject->ap;
    $predios = \App\Models\Predio::orderBy('nome')->get();
@endphp
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-wifi"></i> {{ $tipo->fabricante }} {{ $tipo->nome }}</h1>
            <div class="d-flex gap-2">
                <a href="{{ route('tipos-ap.edit', ['tipoAp' => $tipo]) }}" class="btn btn-warning btn-sm">Editar tipo</a>
                <a href="{{ route('tipos-ap.index') }}" class="btn btn-secondary btn-sm">Voltar</a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <p class="mb-2">
            <strong>Redes:</strong>
            @forelse($tipo->redes as $r)
                <a href="{{ route('redes.show', ['rede' => $r]) }}" class="badge bg-light text-dark border text-decoration-none">{{ $r->nome }}@if($r->vlan) · VLAN {{ $r->vlan }}@endif</a>
            @empty
                <span class="text-muted">nenhuma. <a href="{{ route('tipos-ap.edit', ['tipoAp' => $tipo]) }}">Associe redes</a> para ver os equipamentos.</span>
            @endforelse
        </p>

        @if($tipo->redes->isNotEmpty())
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <div class="btn-group btn-group-sm" role="group" id="filtro-status">
                    <button type="button" class="btn btn-outline-secondary active" data-status="">Todos <span class="badge bg-secondary">{{ $equipamentos->count() }}</span></button>
                    <button type="button" class="btn btn-outline-success" data-status="alocado">Em um prédio <span class="badge bg-success">{{ $alocados->count() }}</span></button>
                    <button type="button" class="btn btn-outline-danger" data-status="faltando">Faltando <span class="badge bg-danger">{{ $faltando->count() }}</span></button>
                </div>
                <input type="search" class="form-control form-control-sm" id="filtro-texto" style="max-width: 280px;" placeholder="Filtrar por patrimônio, MAC, IP, local..." autocomplete="off">
            </div>

            @if($equipamentos->isEmpty())
                <div class="alert alert-info">Nenhum equipamento cadastrado nas redes deste tipo.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle" id="tabela-aps">
                        <thead class="table-light">
                            <tr>
                                <th>Equipamento</th><th>IP</th><th>MAC</th><th>Rede</th><th>Local (equipamento)</th>
                                <th>Prédio</th><th>Planta</th><th style="width: 230px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($equipamentos as $e)
                                @php $ap = $e->ap; @endphp
                                <tr data-status="{{ $ap ? 'alocado' : 'faltando' }}"
                                    data-texto="{{ mb_strtolower(implode(' ', [$e->patrimonio, $e->macaddress, $e->ip, $e->local, $e->descricao, $ap?->predio?->nome, $ap?->planta?->name])) }}">
                                    <td><a href="{{ route('equipamentos.show', ['equipamento' => $e]) }}">{{ $e->rotulo }}</a></td>
                                    <td>{{ $e->ip ?? '—' }}</td>
                                    <td><code>{{ $e->macaddress }}</code></td>
                                    <td><small>{{ $e->rede?->nome }}</small></td>
                                    <td><small>{{ $e->local }}</small></td>
                                    @if($ap)
                                        <td><a href="{{ route('predios.wifi', ['predio' => $ap->predio_id]) }}">{{ $ap->predio?->nome }}</a></td>
                                        <td>
                                            @if($ap->posicionado())
                                                <a href="{{ route('plantas.wifi', ['planta' => $ap->planta_id]) }}">{{ $ap->planta?->name }}</a>
                                            @else
                                                <span class="badge bg-warning text-dark">sem planta</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($ap->tipo_ap_id !== $tipo->id)
                                                <small class="text-muted me-1" title="Cadastrado como AP de outro tipo">tipo {{ $ap->tipo?->nome }}</small>
                                            @endif
                                            <a href="{{ route('aps.edit', ['ap' => $ap]) }}" class="btn btn-outline-secondary btn-sm">Editar AP</a>
                                        </td>
                                    @else
                                        <td colspan="2"><span class="badge bg-danger">falta associar</span></td>
                                        <td>
                                            <select class="form-select form-select-sm cadastrar-ap" data-equipamento="{{ $e->id }}" autocomplete="off">
                                                <option value="">Cadastrar no prédio...</option>
                                                @foreach($predios as $p)
                                                    <option value="{{ route('aps.create', ['predio' => $p, 'equipamento_id' => $e->id, 'tipo_ap_id' => $tipo->id]) }}">{{ $p->nome }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif

        @if($apsForaDasRedes->isNotEmpty())
            <div class="alert alert-warning mt-3">
                <strong>{{ $apsForaDasRedes->count() }} AP(s) deste tipo com equipamento fora das redes do tipo:</strong>
                @foreach($apsForaDasRedes as $ap)
                    <a href="{{ route('aps.edit', ['ap' => $ap]) }}">{{ $ap->nome }}</a> ({{ $ap->equipamento?->rede?->nome ?? 'sem rede' }}, {{ $ap->predio?->nome }})@if(!$loop->last),@endif
                @endforeach
            </div>
        @endif
    </div>
</div>

@include('partials.auditoria', ['model' => $tipo, 'filhos' => [[\App\Models\Ap::class, 'tipo_ap_id']]])
@endsection

@section('javascripts_bottom')
@parent
<script>
(function () {
    const tabela = document.getElementById('tabela-aps');
    if (!tabela) return;
    let status = '';
    const texto = document.getElementById('filtro-texto');
    function filtrar() {
        const q = texto.value.trim().toLowerCase();
        tabela.querySelectorAll('tbody tr').forEach(tr => {
            tr.style.display = (!status || tr.dataset.status === status) && (!q || tr.dataset.texto.includes(q)) ? '' : 'none';
        });
    }
    document.querySelectorAll('#filtro-status button').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('#filtro-status button').forEach(x => x.classList.toggle('active', x === b));
        status = b.dataset.status;
        filtrar();
    }));
    texto.addEventListener('input', filtrar);
    document.querySelectorAll('.cadastrar-ap').forEach(s => s.addEventListener('change', () => { if (s.value) location.href = s.value; }));
})();
</script>
@endsection
