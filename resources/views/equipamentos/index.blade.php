@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-desktop"></i> Equipamentos</h1>
            <div class="d-flex gap-2">
                <a href="{{ route('equipamentos.exportar', request()->query()) }}" class="btn btn-outline-dark"><i class="fas fa-file-csv"></i> Exportar (CSV)</a>
                <a href="{{ route('equipamentos.create') }}" class="btn btn-success"><i class="fas fa-plus"></i> Novo equipamento</a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('equipamentos.index') }}" class="mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="MAC, patrimônio, IP, local, descrição ou responsável">
                </div>
                <div class="col-md-3">
                    <select name="rede_id" class="form-select">
                        <option value="">Todas as redes</option>
                        @foreach($redes as $rede)
                            <option value="{{ $rede->id }}" @selected(request('rede_id') == $rede->id)>{{ $rede->rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    <label class="mb-0 me-2"><input type="checkbox" class="form-check-input solto" name="vencidos" value="1" @checked(request()->boolean('vencidos'))> Vencidos</label>
                    <label class="mb-0"><input type="checkbox" class="form-check-input solto" name="naoalocados" value="1" @checked(request()->boolean('naoalocados'))> Sem IP</label>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                    @if(request()->hasAny(['search', 'rede_id', 'vencidos', 'naoalocados']))
                        <a href="{{ route('equipamentos.index') }}" class="btn btn-link">limpar</a>
                    @endif
                </div>
            </div>
        </form>

        <p class="small text-muted mb-2">{{ $equipamentos->total() }} equipamento(s).</p>

        @if($equipamentos->isEmpty())
            <div class="alert alert-info">Nenhum equipamento encontrado.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>MAC address</th>
                            <th>Patrimônio</th>
                            <th>IP</th>
                            <th>Rede</th>
                            <th>Vencimento</th>
                            <th>Responsável</th>
                            <th>Local / descrição</th>
                            <th style="width: 110px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($equipamentos as $equipamento)
                            <tr>
                                <td><a href="{{ route('equipamentos.show', $equipamento) }}"><code>{{ $equipamento->macaddress }}</code></a></td>
                                <td>{{ $equipamento->patrimonio }}</td>
                                <td>{!! $equipamento->ip ? e($equipamento->ip) : '<span class="badge badge-warning">sem IP</span>' !!}</td>
                                <td>
                                    @if($equipamento->rede)
                                        @can('admin')
                                            <a href="{{ route('redes.show', $equipamento->rede) }}">{{ $equipamento->rede->nome }}</a>
                                        @else
                                            {{ $equipamento->rede->nome }}
                                        @endcan
                                        <br><small class="text-muted">{{ $equipamento->rede->iprede }}/{{ $equipamento->rede->cidr }}</small>
                                    @endif
                                </td>
                                <td class="{{ $equipamento->vencido ? 'text-danger fw-semibold' : '' }}">{{ $equipamento->vencimento?->format('d/m/Y') }}</td>
                                <td>{{ $equipamento->user?->name }}</td>
                                <td class="small">
                                    @if($equipamento->local)<strong>{{ $equipamento->local }}</strong><br>@endif
                                    {{ \Illuminate\Support\Str::limit($equipamento->descricao, 120) }}
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('equipamentos.edit', $equipamento) }}" class="btn btn-warning btn-sm" title="Editar"><i class="fas fa-pen"></i></a>
                                        <form action="{{ route('equipamentos.destroy', $equipamento) }}" method="POST">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm" title="Excluir" data-confirm="Excluir o equipamento {{ $equipamento->macaddress }}?" onclick="return confirm(this.dataset.confirm)"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $equipamentos->links() }}
        @endif
    </div>
</div>
@endsection
