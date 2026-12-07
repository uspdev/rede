@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp d-flex justify-content-between align-items-center">
        <span class="h4 mb-0 text-dark"><i class="fas fa-microchip"></i> Modelos de Switch</span>
        <a href="/modelo-switches/create" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Novo Modelo</a>
    </div>
    <div class="card-body p-0">
        <div class="d-flex flex-wrap align-items-center px-3 py-2 border-bottom bg-light" style="gap: 1.5rem;">
            <div><span class="h5 mb-0">{{ $nasRedes }}</span> <span class="small text-muted">equipamentos ativos nas redes dos switches</span></div>
            <div style="min-width: 260px;">
                <div class="small text-muted mb-1">já cadastrados como switch num rack</div>
                @include('tipos-ap.partials.progresso', ['alocados' => $jaSwitches, 'total' => $nasRedes])
            </div>
            @if($nasRedes > $jaSwitches)
                <a href="{{ route('modelo-switches.pendentes') }}" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-list"></i> Ver os {{ $nasRedes - $jaSwitches }} que não estão em racks
                </a>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Fabricante</th>
                        <th>Modelo</th>
                        <th>Portas</th>
                        <th>Numeração</th>
                        <th>PoE</th>
                        <th>Redes</th>
                        <th class="text-right">Switches</th>
                        <th width="220px">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($modelos as $modelo)
                    <tr>
                        <td><strong>{{ $modelo->fabricante }}</strong></td>
                        <td><a href="/modelo-switches/{{ $modelo->id }}">{{ $modelo->nome }}</a></td>
                        <td>{{ $modelo->qtde_portas }}</td>
                        <td>{{ ucfirst($modelo->numeracao_portas ?? 'horizontal') }}</td>
                        <td>{!! $modelo->poe ? '<i class="fa fa-check" aria-hidden="true"></i>' : '' !!}</td>
                        <td class="small">
                            @forelse($modelo->redes as $r)
                                <div>{{ $r->nome }}@if($r->vlan) <span class="text-muted">(VLAN {{ $r->vlan }})</span>@endif</div>
                            @empty
                                <span class="badge badge-warning">sem rede</span>
                            @endforelse
                        </td>
                        <td class="text-right">
                            <span class="badge badge-pill {{ $modelo->network_switches_count ? 'badge-primary' : 'badge-light' }}" style="font-size: .9rem;">{{ $modelo->network_switches_count }}</span>
                        </td>
                        <td>
                            <a href="/modelo-switches/{{ $modelo->id }}" class="btn btn-outline-primary btn-sm">Ver</a>
                            <a href="/modelo-switches/{{ $modelo->id }}/edit" class="btn btn-warning btn-sm">Editar</a>
                            <form action="/modelo-switches/{{ $modelo->id }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Tem certeza que deseja excluir este modelo?')">
                                    Excluir
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-light font-weight-bold">
                        <td colspan="6">Total · {{ $modelos->count() }} {{ $modelos->count() === 1 ? 'modelo' : 'modelos' }}</td>
                        <td class="text-right"><span class="badge badge-pill badge-dark" style="font-size: .9rem;">{{ $modelos->sum('network_switches_count') }}</span></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
