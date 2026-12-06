@extends('main')

@section('content')
@include('predios.partials.cabecalho', ['aba' => 'wifi'])

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <h2 class="h6 mb-0"><i class="fas fa-map text-secondary"></i> Mapa de cobertura por planta</h2>
            <small class="text-muted">Posicione os APs e veja a cobertura estimada (2,4 ou 5 GHz).</small>
        </div>
        @if($plantas->isEmpty())
            <div class="alert alert-info mb-0">Este prédio não tem plantas. <a href="{{ route('plantas.index', ['predio' => $predio]) }}">Envie uma planta</a> para montar o mapa de cobertura.</div>
        @else
            <div class="d-flex flex-wrap gap-2">
                @foreach($plantas as $planta)
                    <a href="{{ route('plantas.wifi', ['planta' => $planta]) }}" class="btn btn-outline-primary">
                        <i class="fas fa-wifi"></i> {{ $planta->name }}
                        <span class="badge bg-primary ms-1">{{ $planta->aps_count }} AP(s)</span>
                        @unless($planta->temEscala())<span class="badge bg-warning text-dark ms-1" title="Defina a escala para calcular a cobertura">sem escala</span>@endunless
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h2 class="h6 mb-0"><i class="fas fa-wifi text-secondary"></i> Access points <span class="badge bg-secondary">{{ $aps->count() }}</span></h2>
            <div class="d-flex gap-2">
                <a href="{{ route('tipos-ap.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sliders-h"></i> Tipos de AP</a>
                @if($temTipos)
                    <a href="{{ route('aps.create', ['predio' => $predio]) }}" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Novo AP</a>
                @else
                    <a href="{{ route('tipos-ap.create') }}" class="btn btn-success btn-sm" title="Cadastre primeiro um tipo de AP (já vem com o R650)"><i class="fas fa-plus"></i> Cadastrar tipo de AP</a>
                @endif
            </div>
        </div>

        @if($aps->isEmpty())
            <div class="alert alert-info mb-0">Nenhum AP cadastrado neste prédio.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>AP</th><th>Tipo</th><th>Planta</th><th>Montagem</th>
                            <th class="text-center">Canal 2,4</th><th class="text-center">Canal 5</th>
                            <th>Patch panel · porta</th><th>Switch · porta</th><th width="140px">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($aps as $ap)
                            <tr>
                                <td><strong>{{ $ap->nome }}</strong>@if($ap->patrimonio)<br><small class="text-muted" title="Patrimônio">Pat. {{ $ap->patrimonio }}</small>@endif @if($ap->comentario)<br><small class="text-muted">{{ $ap->comentario }}</small>@endif</td>
                                <td>{{ $ap->tipo?->fabricante }} {{ $ap->tipo?->nome }}</td>
                                <td>
                                    @if($ap->posicionado())
                                        <a href="{{ route('plantas.wifi', ['planta' => $ap->planta_id]) }}">{{ $ap->planta?->name }}</a>
                                    @else
                                        <span class="text-muted">não posicionado</span>
                                    @endif
                                </td>
                                <td>{{ $ap->montagem === 'parede' ? 'Parede · ' . $ap->azimute . '°' : 'Teto' }}</td>
                                <td class="text-center">{{ $ap->canal_2g === 0 ? 'Auto' : ($ap->canal_2g ?? '—') }}@if($ap->largura_2g)<br><small class="text-muted">{{ $ap->largura_2g }} MHz</small>@endif</td>
                                <td class="text-center">{{ $ap->canal_5g === 0 ? 'Auto' : ($ap->canal_5g ?? '—') }}@if($ap->largura_5g)<br><small class="text-muted">{{ $ap->largura_5g }} MHz</small>@endif</td>
                                <td>{!! $ap->patchPanel ? e($ap->patchPanel->rack?->nome . ' / ' . $ap->patchPanel->nome) . ' · <strong>' . $ap->porta_patch_panel . '</strong>' : '<span class="text-muted">—</span>' !!}</td>
                                <td>{!! $ap->networkSwitch ? e($ap->networkSwitch->hostname) . ' · <strong>' . $ap->porta_switch . '</strong>' : '<span class="text-muted">—</span>' !!}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('aps.edit', ['ap' => $ap]) }}" class="btn btn-warning btn-sm">Editar</a>
                                        <form action="{{ route('aps.destroy', ['ap' => $ap]) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Excluir o AP {{ $ap->nome }}?')">Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
