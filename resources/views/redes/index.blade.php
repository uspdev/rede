@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-sitemap"></i> Redes</h1>
            <div class="d-flex gap-2">
                <a href="{{ route('redes.migrar') }}" class="btn btn-outline-dark"><i class="fas fa-exchange-alt"></i> Migrar equipamentos</a>
                <a href="{{ route('redes.create') }}" class="btn btn-success"><i class="fas fa-plus"></i> Nova rede</a>
            </div>
        </div>
    </div>
    <div class="card-body">
        @if($redes->isEmpty())
            <div class="alert alert-info">Nenhuma rede cadastrada.</div>
        @else
            <p class="mb-2">
                <span class="text-muted small">{{ $redes->count() }} rede(s) ·</span>
                <strong>{{ number_format($redes->sum('equipamentos_count'), 0, ',', '.') }}</strong>
                <span class="text-muted small">equipamentos ativos com IP</span>
            </p>
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nome</th>
                            <th>Rede</th>
                            <th>VLAN</th>
                            <th>Prédios</th>
                            <th>Gateway</th>
                            <th class="text-right" title="Equipamentos ativos, com IP na rede">Equipamentos ativos</th>
                            <th>DHCP</th>
                            <th style="width: 110px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($redes as $rede)
                            <tr>
                                <td>
                                    <a href="{{ route('redes.show', $rede) }}"><strong>{{ $rede->nome }}</strong></a>
                                </td>
                                <td><code>{{ $rede->iprede }}/{{ $rede->cidr }}</code></td>
                                <td>{{ $rede->vlan }}</td>
                                <td class="small">
                                    @forelse($rede->predios as $predio)
                                        <a href="{{ route('predios.show', $predio) }}" class="badge badge-light border text-decoration-none">{{ $predio->nome }}</a>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td>{{ $rede->gateway }}</td>
                                <td class="text-right">{{ number_format($rede->equipamentos_count, 0, ',', '.') }}</td>
                                <td>{!! $rede->active_dhcp ? '<span class="badge badge-success">ativa</span>' : '<span class="badge badge-light">fora</span>' !!}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('redes.edit', $rede) }}" class="btn btn-warning btn-sm" title="Editar"><i class="fas fa-pen"></i></a>
                                        <form action="{{ route('redes.destroy', $rede) }}" method="POST">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm" title="Excluir" data-confirm="Excluir a rede {{ $rede->nome }}? Os {{ $rede->equipamentos_count }} equipamento(s) dela ficarão sem rede e sem IP." onclick="return confirm(this.dataset.confirm)"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-light font-weight-bold">
                            <td colspan="6">Total</td>
                            <td class="text-right">{{ number_format($redes->sum('equipamentos_count'), 0, ',', '.') }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
