@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-sitemap"></i> {{ $rede->nome }} <small class="text-muted">{{ $rede->iprede }}/{{ $rede->cidr }}</small></h1>
            <div class="d-flex gap-2">
                <a href="{{ route('redes.index') }}" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i> Redes</a>
                <a href="{{ route('redes.edit', $rede) }}" class="btn btn-warning btn-sm"><i class="fas fa-pen"></i> Editar</a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Rede</dt><dd class="col-sm-8"><code>{{ $rede->iprede }}/{{ $rede->cidr }}</code></dd>
                    <dt class="col-sm-4">Gateway</dt><dd class="col-sm-8">{{ $rede->gateway }}</dd>
                    <dt class="col-sm-4">VLAN</dt><dd class="col-sm-8">{{ $rede->vlan ?? '—' }}</dd>
                    <dt class="col-sm-4">Prédios</dt>
                    <dd class="col-sm-8">
                        @forelse($rede->predios as $predio)
                            <a href="{{ route('predios.show', $predio) }}" class="badge badge-light border text-decoration-none">{{ $predio->nome }}</a>
                        @empty
                            —
                        @endforelse
                    </dd>
                    <dt class="col-sm-4">IPs livres</dt><dd class="col-sm-8">{{ $disponiveis }}</dd>
                </dl>
            </div>
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-4">DHCP</dt><dd class="col-sm-8">{!! $rede->active_dhcp ? '<span class="badge badge-success">ativa</span>' : '<span class="badge badge-light">fora da configuração</span>' !!}</dd>
                    <dt class="col-sm-4">MAC authentication</dt><dd class="col-sm-8">{!! $rede->mac_authentication ? '<span class="badge badge-success">MACs expostos</span>' : '<span class="badge badge-light">não</span>' !!}</dd>
                    <dt class="col-sm-4">shared-network</dt><dd class="col-sm-8"><code>{{ \App\Support\DhcpConfig::sharedNetwork($rede) }}</code></dd>
                    <dt class="col-sm-4">DNS</dt><dd class="col-sm-8">{{ $rede->dns ?: '—' }}</dd>
                    <dt class="col-sm-4">NTP</dt><dd class="col-sm-8">{{ $rede->ntp ?: '—' }}</dd>
                    <dt class="col-sm-4">NetBIOS</dt><dd class="col-sm-8">{{ $rede->netbios ?: '—' }}</dd>
                    <dt class="col-sm-4">Domínio (AD)</dt><dd class="col-sm-8">{{ $rede->ad_domain ?: '—' }}</dd>
                    <dt class="col-sm-4">Opções da subnet</dt><dd class="col-sm-8"><pre class="mb-0 small">{{ $rede->dhcpd_subnet_options }}</pre></dd>
                    <dt class="col-sm-4">Opções da subnet (Kea)</dt><dd class="col-sm-8"><pre class="mb-0 small">{{ $rede->kea_subnet_options ?: '—' }}</pre></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">
        <strong><i class="fas fa-user-shield"></i> Administradores da rede</strong>
        <span class="badge badge-secondary ms-1">{{ $rede->administradores->count() }}</span>
    </div>
    <div class="card-body">
        <p class="small text-muted mb-3">
            Pessoas que não são administradoras do sistema mas podem <strong>cadastrar, alterar, desativar e remover os equipamentos desta rede</strong>.
            Elas não veem nem alteram os parâmetros da rede (IP, gateway, DHCP...) nem as outras redes.
        </p>

        @if($rede->administradores->isNotEmpty())
            <ul class="list-group mb-3" style="max-width: 640px;">
                @foreach($rede->administradores as $adm)
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                        <span>
                            <i class="fas fa-user text-secondary me-1"></i> {{ $adm->name }}
                            @if($adm->codpes)<small class="text-muted ms-1">{{ $adm->codpes }}</small>@endif
                            <small class="text-muted ms-2" title="Desde">desde {{ $adm->pivot->created_at?->format('d/m/Y') }}</small>
                        </span>
                        <form action="{{ route('redes.administradores.destroy', [$rede, $adm]) }}" method="POST" class="mb-0">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm" data-confirm="Tirar de {{ $adm->name }} a administração dos equipamentos da rede {{ $rede->nome }}?" onclick="return confirm(this.dataset.confirm)">
                                <i class="fas fa-user-minus"></i> Remover
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <form action="{{ route('redes.administradores.store', $rede) }}" method="POST" class="d-flex gap-2 align-items-start flex-wrap" style="max-width: 640px;">
            @csrf
            <div class="flex-grow-1">
                <input type="text" class="form-control form-control-sm @error('pessoa') is-invalid @enderror" name="pessoa" list="lista-usuarios"
                       value="{{ old('pessoa') }}" placeholder="Número USP ou nome de quem já entrou no sistema" autocomplete="off" required>
                @error('pessoa')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <datalist id="lista-usuarios">
                    @foreach($usuarios->whereNotIn('id', $rede->administradores->pluck('id')) as $u)
                        <option value="{{ $u->name }}{{ $u->codpes ? ' (' . $u->codpes . ')' : '' }}"></option>
                    @endforeach
                </datalist>
                <small class="text-muted">Quem nunca entrou no sistema pode ser adicionado pelo número USP.</small>
            </div>
            <button class="btn btn-success btn-sm"><i class="fas fa-user-plus"></i> Adicionar</button>
        </form>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-desktop"></i> Equipamentos nesta rede ({{ $equipamentos->count() }}){!! $interfaces->isNotEmpty() ? ' <small class="text-muted">+ ' . $interfaces->count() . ' interface(s) adicional(is)</small>' : '' !!}</strong>
        <a href="{{ route('equipamentos.index', ['rede_id' => $rede->id]) }}" class="small">abrir na busca</a>
    </div>
    <div class="card-body p-0">
        @if($equipamentos->isEmpty() && $interfaces->isEmpty())
            <p class="text-muted small m-3">Nenhum equipamento.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>IP</th><th>MAC address</th><th>Patrimônio</th><th>Local</th><th>Descrição</th></tr>
                    </thead>
                    <tbody>
                        @php
                            // equipamentos (interface principal) e interfaces adicionais, juntos por IP: [registro com IP/MAC, equipamento, interface]
                            $linhas = $equipamentos->map(fn ($e) => [$e, $e, null])
                                ->concat($interfaces->map(fn ($i) => [$i, $i->equipamento, $i]))
                                ->sortBy(fn ($l) => ip2long((string) $l[0]->ip));
                        @endphp
                        @foreach($linhas as [$linha, $equipamento, $interface])
                            <tr>
                                <td>{{ $linha->ip }}</td>
                                <td>
                                    <a href="{{ route('equipamentos.show', $equipamento) }}"><code>{{ $linha->macaddress }}</code></a>
                                    @if($interface)
                                        <span class="badge bg-info text-dark" title="Interface adicional do equipamento {{ $equipamento->macaddress }}"><i class="fas fa-network-wired"></i> {{ $interface->rotulo }}</span>
                                    @endif
                                </td>
                                <td>{{ $equipamento->patrimonio }}</td>
                                <td>{{ $equipamento->local }}</td>
                                <td class="small">{{ \Illuminate\Support\Str::limit($equipamento->descricao, 100) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@include('partials.auditoria', ['model' => $rede])
@endsection
