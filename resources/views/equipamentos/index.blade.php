@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-desktop"></i> Equipamentos {{ request()->boolean('desativados') ? 'desativados' : 'ativos' }}</h1>
            <div class="d-flex gap-2">
                <a href="{{ route('equipamentos.exportar', request()->query()) }}" class="btn btn-outline-dark"><i class="fas fa-file-csv"></i> Exportar (CSV)</a>
                <a href="{{ route('equipamentos.create') }}" class="btn btn-success"><i class="fas fa-plus"></i> Novo equipamento</a>
            </div>
        </div>
    </div>
    <div class="card-body">
        @php($fmt = fn ($n) => number_format($n, 0, ',', '.'))
        <div class="d-flex flex-wrap mb-3" style="gap: .75rem;">
            <a href="{{ route('equipamentos.index') }}" class="border rounded px-3 py-2 text-reset text-decoration-none bg-light">
                <div class="small text-muted"><i class="fas fa-network-wired text-success"></i> Ativos com IP{{ Gate::allows('admin') ? '' : ' nas suas redes' }}</div>
                <div class="h4 mb-0">{{ $fmt($totais['ativos']) }}</div>
            </a>
            @if($totais['rede'])
                <div class="border rounded px-3 py-2 bg-light">
                    <div class="small text-muted"><i class="fas fa-sitemap text-primary"></i> Ativos em {{ $totais['rede']->nome }}</div>
                    <div class="h4 mb-0">{{ $fmt($totais['naRede']) }} <small class="text-muted" style="font-size: .8rem;">· {{ $fmt($totais['livres']) }} IPs livres</small></div>
                </div>
            @endif
            @if(!is_null($totais['desativados']))
                <a href="{{ route('equipamentos.index', ['desativados' => 1]) }}" class="border rounded px-3 py-2 text-reset text-decoration-none bg-light">
                    <div class="small text-muted"><i class="fas fa-power-off text-secondary"></i> Desativados</div>
                    <div class="h4 mb-0 text-muted">{{ $fmt($totais['desativados']) }}</div>
                </a>
            @endif
        </div>

        <form method="GET" action="{{ route('equipamentos.index') }}" class="mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="MAC, patrimônio, IP, local ou descrição">
                </div>
                <div class="col-md-2">
                    <select name="tipo_equipamento_id" class="form-select">
                        <option value="">Todos os tipos</option>
                        @foreach($tiposEquipamento as $tipo)
                            <option value="{{ $tipo->id }}" @selected(request('tipo_equipamento_id') == $tipo->id)>{{ $tipo->nome }}</option>
                        @endforeach
                    </select>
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
                    @can('admin')
                        <label class="mb-0"><input type="checkbox" class="form-check-input solto" name="desativados" value="1" @checked(request()->boolean('desativados'))> Desativados</label>
                    @endcan
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                    @if(request()->hasAny(['search', 'rede_id', 'tipo_equipamento_id', 'desativados']))
                        <a href="{{ route('equipamentos.index') }}" class="btn btn-link">limpar</a>
                    @endif
                </div>
            </div>
        </form>

        <p class="small text-muted mb-2">{{ $fmt($equipamentos->total()) }} equipamento(s) nesta busca.</p>

        @if($equipamentos->isEmpty())
            <div class="alert alert-info">Nenhum equipamento encontrado.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>MAC address</th>
                            <th>Patrimônio</th>
                            <th>Tipos</th>
                            <th>IP</th>
                            <th>Rede</th>
                            <th>Local / descrição</th>
                            <th style="width: 110px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($equipamentos as $equipamento)
                            <tr>
                                <td><a href="{{ route('equipamentos.show', $equipamento) }}"><code>{{ $equipamento->macaddress }}</code></a></td>
                                <td>{{ $equipamento->patrimonio }}</td>
                                <td>
                                    @foreach($equipamento->tipos as $tipo)
                                        @include('tipos-equipamento.badge', ['tipo' => $tipo])
                                    @endforeach
                                </td>
                                <td>{!! $equipamento->ip ? e($equipamento->ip) : '<span class="badge bg-secondary">desativado</span>' !!}</td>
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
