@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-desktop"></i> <code class="text-dark">{{ $equipamento->macaddress }}</code></h1>
            <div class="d-flex gap-2">
                <a href="{{ route('equipamentos.index') }}" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i> Equipamentos</a>
                @can('update', $equipamento)
                    <a href="{{ route('equipamentos.edit', $equipamento) }}" class="btn btn-warning btn-sm"><i class="fas fa-pen"></i> {{ $equipamento->ativo ? 'Editar' : 'Editar / ativar' }}</a>
                    @if($equipamento->ativo && auth()->user()->can('desativar', $equipamento))
                        <form action="{{ route('equipamentos.desativar', $equipamento) }}" method="POST">
                            @csrf @method('PUT')
                            <button class="btn btn-secondary btn-sm" data-confirm="Desativar {{ $equipamento->macaddress }}? Ele perde o IP {{ $equipamento->ip }} e sai da rede e do DHCP." onclick="return confirm(this.dataset.confirm)"><i class="fas fa-power-off"></i> Desativar</button>
                        </form>
                    @endif
                @endcan
                @can('delete', $equipamento)
                    <form action="{{ route('equipamentos.destroy', $equipamento) }}" method="POST">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" data-confirm="Excluir o equipamento {{ $equipamento->macaddress }} e seus anexos?" onclick="return confirm(this.dataset.confirm)"><i class="fas fa-trash"></i> Excluir</button>
                    </form>
                @endcan
            </div>
        </div>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-2">Situação</dt>
            <dd class="col-sm-10">{!! $equipamento->ativo ? '<span class="badge bg-success">ativo</span>' : '<span class="badge bg-secondary">desativado</span> <small class="text-muted">sem IP, sem rede e fora do DHCP</small>' !!}</dd>
            <dt class="col-sm-2">Tipo</dt>
            <dd class="col-sm-10">
                @forelse($equipamento->tipos as $tipo)
                    @include('tipos-equipamento.badge', ['tipo' => $tipo])
                @empty
                    —
                @endforelse
            </dd>
            <dt class="col-sm-2">Patrimônio</dt><dd class="col-sm-10">{{ $equipamento->patrimonio ?: '—' }}</dd>
            <dt class="col-sm-2">Local</dt><dd class="col-sm-10">{{ $equipamento->local ?: '—' }}</dd>
            <dt class="col-sm-2">Rede</dt>
            <dd class="col-sm-10">
                @if($equipamento->rede)
                    @can('admin')<a href="{{ route('redes.show', $equipamento->rede) }}">{{ $equipamento->rede->rotulo }}</a>@else{{ $equipamento->rede->rotulo }}@endcan
                @else
                    <span class="badge badge-warning">sem rede</span>
                @endif
            </dd>
            <dt class="col-sm-2">IP</dt><dd class="col-sm-10">{!! $equipamento->ip ? '<strong>' . e($equipamento->ip) . '</strong>' : '<span class="badge badge-warning">sem IP</span>' !!}</dd>
            <dt class="col-sm-2">Descrição</dt><dd class="col-sm-10">{!! nl2br(e($equipamento->descricao)) ?: '—' !!}</dd>
            @if($equipamento->modeloSwitch)
                <dt class="col-sm-2">Modelo do switch</dt>
                <dd class="col-sm-10">{{ trim($equipamento->modeloSwitch->fabricante . ' ' . $equipamento->modeloSwitch->nome) }} <small class="text-muted">({{ $equipamento->modeloSwitch->qtde_portas }} portas)</small></dd>
            @endif
            @if($equipamento->tipoAp)
                <dt class="col-sm-2">Access point</dt>
                <dd class="col-sm-10">
                    {{ trim($equipamento->tipoAp->fabricante . ' ' . $equipamento->tipoAp->nome) }}
                    @if($equipamento->ap)
                        · {{ $equipamento->ap->predio?->nome }}@if($equipamento->ap->planta) · planta {{ $equipamento->ap->planta->name }}@else <small class="text-muted">(ainda não posicionado na planta)</small>@endif
                        · antena no {{ mb_strtolower(\App\Models\Ap::MONTAGENS[$equipamento->ap->montagem] ?? $equipamento->ap->montagem) }}
                        @can('admin') · <a href="{{ route('predios.wifi', ['predio' => $equipamento->ap->predio_id]) }}">mapa de cobertura</a>@endcan
                    @else
                        <small class="text-muted">· ainda sem prédio</small>
                    @endif
                </dd>
            @endif
            @if($equipamento->rack)
                <dt class="col-sm-2">Rack</dt>
                <dd class="col-sm-10">
                    @can('admin')<a href="{{ route('racks.show', ['rack' => $equipamento->rack]) }}">Rack {{ $equipamento->rack->nome }}</a>@else Rack {{ $equipamento->rack->nome }}@endcan
                    <small class="text-muted">{{ collect([$equipamento->rack->predio?->nome, $equipamento->rack->telecomRoom?->nome])->filter()->join(' · ') }}</small>
                </dd>
            @endif
            <dt class="col-sm-2">Ligação</dt>
            <dd class="col-sm-10">@include('equipamentos.partials.ligacao-texto')</dd>
            @if($sw = $equipamento->networkSwitch)
                <dt class="col-sm-2">Switch</dt>
                <dd class="col-sm-10">
                    <i class="fas fa-network-wired text-muted"></i>
                    @can('admin')<a href="{{ route('switches.show', ['switch' => $sw]) }}">{{ $sw->modeloSwitch?->nome ?? 'switch' }}</a>@else{{ $sw->modeloSwitch?->nome ?? 'switch' }}@endcan
                    <small class="text-muted">no rack {{ $sw->rack?->nome }}{{ $sw->rack?->telecomRoom ? ' · ' . $sw->rack->telecomRoom->nome : '' }}{{ $sw->rack?->predio ? ' · ' . $sw->rack->predio->nome : '' }}</small>
                </dd>
            @endif
        </dl>
    </div>
</div>

@include('equipamentos.partials.interfaces')

<div class="card mt-3">
    <div class="card-header"><strong><i class="fas fa-paperclip"></i> Arquivos</strong></div>
    <div class="card-body">
        @can('update', $equipamento)
            <form action="{{ route('files.store', $equipamento) }}" method="POST" enctype="multipart/form-data" class="d-flex gap-2 align-items-center mb-3">
                @csrf
                <input type="file" class="form-control-file" name="file" required style="max-width: 420px;">
                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-upload"></i> Enviar</button>
            </form>
        @endcan

        @if($equipamento->files->isEmpty())
            <p class="text-muted small mb-0">Nenhum arquivo.</p>
        @else
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Arquivo</th><th style="width: 130px;">Enviado em</th><th style="width: 70px;"></th></tr></thead>
                <tbody>
                    @foreach($equipamento->files as $file)
                        <tr>
                            <td>
                                <a href="{{ route('files.show', $file) }}" target="{{ $file->imagem ? '_blank' : '_self' }}">
                                    @if($file->imagem)
                                        <img src="{{ route('files.show', $file) }}" alt="{{ $file->original_name }}" style="max-width: 100px; max-height: 80px;" class="border rounded me-2">
                                    @endif
                                    {{ $file->original_name }}
                                </a>
                            </td>
                            <td class="small">{{ $file->created_at?->format('d/m/Y') }}</td>
                            <td>
                                @can('delete', $equipamento)
                                    <form action="{{ route('files.destroy', $file) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" data-confirm="Excluir o arquivo {{ $file->original_name }}?" onclick="return confirm(this.dataset.confirm)"><i class="fas fa-trash"></i></button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

@include('partials.auditoria', ['model' => $equipamento, 'filhos' => [[\App\Models\InterfaceRede::class, 'equipamento_id']]])
@endsection
