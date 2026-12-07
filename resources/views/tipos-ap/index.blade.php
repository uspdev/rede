@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-wifi"></i> Tipos de AP</h1>
            <a href="{{ route('tipos-ap.create') }}" class="btn btn-success"><i class="fas fa-plus"></i> Novo tipo</a>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted small">Parâmetros de rádio de cada modelo de access point, usados para estimar a cobertura no mapa de calor das plantas.</p>
        @if($tipos->isEmpty())
            <div class="alert alert-info">Nenhum tipo de AP cadastrado. O primeiro já vem preenchido com o RUCKUS R650.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Modelo</th>
                            <th class="text-end">Potência 2,4 / 5 GHz</th>
                            <th class="text-end">Ganho</th>
                            <th class="text-end">Sensibilidade</th>
                            <th>Redes</th>
                            <th class="text-right" title="Equipamentos ativos nas redes do tipo">APs nas redes</th>
                            <th style="min-width: 190px;" title="APs já posicionados num prédio">Alocados em prédios</th>
                            <th width="230px">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tipos as $tipo)
                            <tr>
                                <td><a href="{{ route('tipos-ap.show', ['tipoAp' => $tipo]) }}"><strong>{{ $tipo->fabricante }} {{ $tipo->nome }}</strong></a></td>
                                <td class="text-end">{{ $tipo->potencia_2g }} / {{ $tipo->potencia_5g }} dBm</td>
                                <td class="text-end">{{ $tipo->ganho_2g }} / {{ $tipo->ganho_5g }} dBi</td>
                                <td class="text-end">{{ $tipo->sensibilidade_2g }} / {{ $tipo->sensibilidade_5g }} dBm</td>
                                <td>
                                    @forelse($tipo->redes as $r)
                                        <div>{{ $r->nome }}@if($r->vlan) <small class="text-muted">(VLAN {{ $r->vlan }})</small>@endif</div>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td class="text-right"><span class="h6 mb-0">{{ $tipo->total_redes }}</span></td>
                                <td>@include('tipos-ap.partials.progresso', ['alocados' => $tipo->total_alocados, 'total' => $tipo->total_redes])</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('tipos-ap.show', ['tipoAp' => $tipo]) }}" class="btn btn-outline-primary btn-sm">Ver APs</a>
                                        <a href="{{ route('tipos-ap.edit', ['tipoAp' => $tipo]) }}" class="btn btn-warning btn-sm">Editar</a>
                                        <form action="{{ route('tipos-ap.destroy', ['tipoAp' => $tipo]) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Excluir o tipo de AP {{ $tipo->nome }}?')">Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    @if($tipos->count() > 1)
                        <tfoot>
                            <tr class="table-light font-weight-bold">
                                <td colspan="5">Total</td>
                                <td class="text-right"><span class="h6 mb-0 font-weight-bold">{{ $somaRedes }}</span></td>
                                <td>@include('tipos-ap.partials.progresso', ['alocados' => $somaAlocados, 'total' => $somaRedes])</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
