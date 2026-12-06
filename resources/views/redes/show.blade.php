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
                    <dt class="col-sm-4">IPs livres</dt><dd class="col-sm-8">{{ $disponiveis }}</dd>
                </dl>
            </div>
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-4">DHCP</dt><dd class="col-sm-8">{!! $rede->active_dhcp ? '<span class="badge badge-success">ativa</span>' : '<span class="badge badge-light">fora da configuração</span>' !!}</dd>
                    <dt class="col-sm-4">shared-network</dt><dd class="col-sm-8">{{ $rede->shared_network }}</dd>
                    <dt class="col-sm-4">DNS</dt><dd class="col-sm-8">{{ $rede->dns ?: '—' }}</dd>
                    <dt class="col-sm-4">NTP</dt><dd class="col-sm-8">{{ $rede->ntp ?: '—' }}</dd>
                    <dt class="col-sm-4">NetBIOS</dt><dd class="col-sm-8">{{ $rede->netbios ?: '—' }}</dd>
                    <dt class="col-sm-4">Domínio (AD)</dt><dd class="col-sm-8">{{ $rede->ad_domain ?: '—' }}</dd>
                    <dt class="col-sm-4">Opções da subnet</dt><dd class="col-sm-8"><pre class="mb-0 small">{{ $rede->dhcpd_subnet_options }}</pre></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-desktop"></i> Equipamentos nesta rede ({{ $equipamentos->count() }})</strong>
        <a href="{{ route('equipamentos.index', ['rede_id' => $rede->id]) }}" class="small">abrir na busca</a>
    </div>
    <div class="card-body p-0">
        @if($equipamentos->isEmpty())
            <p class="text-muted small m-3">Nenhum equipamento.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>IP</th><th>MAC address</th><th>Patrimônio</th><th>Local</th><th>Responsável</th><th>Descrição</th></tr>
                    </thead>
                    <tbody>
                        @foreach($equipamentos as $equipamento)
                            <tr>
                                <td>{{ $equipamento->ip }}</td>
                                <td><a href="{{ route('equipamentos.show', $equipamento) }}"><code>{{ $equipamento->macaddress }}</code></a></td>
                                <td>{{ $equipamento->patrimonio }}</td>
                                <td>{{ $equipamento->local }}</td>
                                <td>{{ $equipamento->user?->name }}</td>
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
