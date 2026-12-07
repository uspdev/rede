@extends('main')

@section('content')
@php
    $racks = \App\Models\Rack::with('telecomRoom', 'predio')->orderBy('predio_id')->orderBy('telecom_room_id')->orderBy('nome')->get();
    // switches deste modelo cujo equipamento saiu das redes do modelo (ou foi desativado)
    $foraDasRedes = $switches->reject(fn ($s) => $s->equipamento?->ativo && $redesIds->contains($s->equipamento->rede_id));
@endphp
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-microchip"></i> {{ $modelo->fabricante }} {{ $modelo->nome }}
                <small class="text-muted" style="font-size: .9rem;">{{ $modelo->qtde_portas }} portas{{ $modelo->poe ? ' · PoE' : '' }}</small></h1>
            <div class="d-flex gap-2">
                <a href="/modelo-switches/{{ $modelo->id }}/edit" class="btn btn-warning btn-sm">Editar modelo</a>
                <a href="/modelo-switches" class="btn btn-secondary btn-sm">Voltar</a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <p class="mb-3">
            <strong>Redes:</strong>
            @forelse($modelo->redes as $r)
                <a href="{{ route('redes.show', ['rede' => $r]) }}" class="badge bg-light text-dark border text-decoration-none">{{ $r->nome }}@if($r->vlan) · VLAN {{ $r->vlan }}@endif</a>
            @empty
                <span class="text-muted">nenhuma. <a href="/modelo-switches/{{ $modelo->id }}/edit">Associe redes</a> para escolher os equipamentos.</span>
            @endforelse
        </p>

        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <div class="btn-group btn-group-sm" role="group" id="filtro-status">
                <button type="button" class="btn btn-outline-secondary active" data-status="">Todos <span class="badge bg-secondary">{{ $switches->count() + $semSwitch->count() }}</span></button>
                <button type="button" class="btn btn-outline-success" data-status="alocado">Switches deste modelo <span class="badge bg-success">{{ $switches->count() }}</span></button>
                <button type="button" class="btn btn-outline-danger" data-status="faltando">Ainda sem switch <span class="badge bg-danger">{{ $semSwitch->count() }}</span></button>
            </div>
            <input type="search" class="form-control form-control-sm" id="filtro-texto" style="max-width: 280px;" placeholder="Filtrar por patrimônio, IP, rack, prédio..." autocomplete="off">
        </div>

        @if($foraDasRedes->isNotEmpty())
            <div class="alert alert-warning small py-2">
                <i class="fas fa-exclamation-triangle"></i>
                {{ $foraDasRedes->count() }} switch(es) deste modelo com equipamento desativado ou fora das redes do modelo:
                {{ $foraDasRedes->map(fn ($s) => $s->hostname)->join(', ') }}.
            </div>
        @endif

        @if($switches->isEmpty() && $semSwitch->isEmpty())
            <div class="alert alert-info">Nenhum switch deste modelo e nenhum equipamento livre nas redes dele.</div>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle" id="tabela">
                    <thead class="table-light">
                        <tr>
                            <th>Equipamento</th><th>IP</th><th>MAC</th><th>Rede</th>
                            <th>Prédio</th><th>TR</th><th>Rack</th><th style="width: 230px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($switches as $s)
                            @php $e = $s->equipamento; @endphp
                            <tr data-status="alocado"
                                data-texto="{{ mb_strtolower(implode(' ', [$e?->patrimonio, $e?->macaddress, $e?->ip, $e?->local, $s->rack?->nome, $s->rack?->telecomRoom?->nome, $s->rack?->predio?->nome])) }}">
                                <td><a href="{{ route('switches.show', ['switch' => $s]) }}"><strong>{{ $s->hostname }}</strong></a></td>
                                <td>{!! $e?->ip ? e($e->ip) : '<span class="badge badge-secondary">sem IP</span>' !!}</td>
                                <td><code>{{ $e?->macaddress }}</code></td>
                                <td><small>{{ $e?->rede?->nome }}</small></td>
                                <td>{{ $s->rack?->predio?->nome }}</td>
                                <td>{{ $s->rack?->telecomRoom?->nome ?? '—' }}</td>
                                <td>@if($s->rack)<a href="{{ route('racks.show', ['rack' => $s->rack]) }}">{{ $s->rack->nome }}</a>@endif</td>
                                <td><a href="{{ route('switches.edit', ['switch' => $s]) }}" class="btn btn-outline-secondary btn-sm">Editar switch</a></td>
                            </tr>
                        @endforeach
                        @foreach($semSwitch as $e)
                            <tr data-status="faltando"
                                data-texto="{{ mb_strtolower(implode(' ', [$e->patrimonio, $e->macaddress, $e->ip, $e->local, $e->descricao])) }}">
                                <td><a href="{{ route('equipamentos.show', ['equipamento' => $e]) }}">{{ $e->rotulo }}</a></td>
                                <td>{{ $e->ip }}</td>
                                <td><code>{{ $e->macaddress }}</code></td>
                                <td><small>{{ $e->rede?->nome }}</small></td>
                                <td colspan="3"><span class="badge bg-danger">ainda não é switch</span> <small class="text-muted">{{ $e->local }}</small></td>
                                <td>
                                    <select class="form-control form-control-sm cadastrar-switch" data-equipamento="{{ $e->id }}" autocomplete="off">
                                        <option value="">Cadastrar no rack...</option>
                                        @foreach($racks as $rack)
                                            <option value="{{ $rack->id }}">{{ $rack->predio?->nome }} · {{ $rack->telecomRoom?->nome ? $rack->telecomRoom->nome . ' · ' : '' }}{{ $rack->nome }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@include('partials.auditoria', ['model' => $modelo, 'filhos' => [[\App\Models\NetworkSwitch::class, 'modelo_switch_id']]])
@endsection

@section('javascripts_bottom')
@parent
<script>
(function () {
    const CRIAR = @json(route('switches.create'));
    const MODELO = @json($modelo->id);
    let status = '';
    const filtroTexto = document.getElementById('filtro-texto');

    function filtrar() {
        const q = filtroTexto.value.trim().toLowerCase();
        document.querySelectorAll('#tabela tbody tr').forEach(tr => {
            tr.style.display = (!status || tr.dataset.status === status) && (!q || tr.dataset.texto.includes(q)) ? '' : 'none';
        });
    }
    document.querySelectorAll('#filtro-status button').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('#filtro-status button').forEach(x => x.classList.remove('active'));
        b.classList.add('active');
        status = b.dataset.status;
        filtrar();
    }));
    filtroTexto.addEventListener('input', filtrar);

    // escolheu o rack: abre o cadastro do switch já com modelo, rack e equipamento
    document.querySelectorAll('.cadastrar-switch').forEach(sel => sel.addEventListener('change', () => {
        if (!sel.value) return;
        const p = new URLSearchParams({ modelo_switch_id: MODELO, rack_id: sel.value, equipamento_id: sel.dataset.equipamento });
        window.location = `${CRIAR}?${p}`;
    }));
})();
</script>
@endsection
