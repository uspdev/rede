@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <span class="h4 mb-0 text-dark"><i class="fas fa-cog"></i> Configurações do DHCP</span>
    </div>
    <div class="card-body">
        <h2 class="h6">Gerar configuração</h2>
        <p class="small text-muted mb-2">Redes marcadas para o DHCP, com IP fixo para cada equipamento (MAC address).
            As redes são agrupadas em shared-networks pela VLAN (<code>vlan1084</code>...): um equipamento só recebe IP na VLAN da sua rede.</p>
        <div class="d-flex gap-2 mb-2">
            <a href="{{ route('config.dhcpd') }}" target="_blank" class="btn btn-success"><i class="fas fa-file-alt"></i> dhcpd.conf (ISC)</a>
            <a href="{{ route('config.kea') }}" target="_blank" class="btn btn-info"><i class="fas fa-file-code"></i> Kea (JSON)</a>
            <a href="{{ route('config.mac-authentication') }}" target="_blank" class="btn btn-secondary" title="MACs das redes marcadas com MAC authentication"><i class="fas fa-user-shield"></i> MAC authentication</a>
        </div>
        <p class="small mb-4">
            Servidores DHCP baixam a configuração pela API:
            <code>curl -s -X POST -d consumer_deploy_key=CHAVE {{ url('/api/dhcpd.conf') }}</code> (ou <code>/api/kea</code>).
            Lista de MAC authentication: <code>/api/mac-authentication</code> (JSON; com <code>-d formato=txt</code>, um MAC por linha).
            @unless($apiHabilitada)
                <span class="text-danger">A API está desligada: defina <code>CONSUMER_DEPLOY_KEY</code> no .env.</span>
            @endunless
        </p>

        <h2 class="h6">Configurações</h2>
        <form action="{{ route('config.salvar') }}" method="POST" style="max-width: 800px;">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="dhcp_global">Parâmetros globais do dhcpd.conf</label>
                <textarea class="form-control text-monospace" id="dhcp_global" name="dhcp_global" rows="6">{{ old('dhcp_global', $dhcpGlobal) }}</textarea>
                <small class="text-muted">Usado só no dhcpd.conf.</small>
            </div>
            <div class="mb-3">
                <label class="form-label" for="kea_global">Configuração global do Kea (JSON)</label>
                <textarea class="form-control text-monospace" id="kea_global" name="kea_global" rows="10" placeholder='{ "client-classes": [ ... ] }'>{{ old('kea_global', $keaGlobal) }}</textarea>
                @error('kea_global')<div class="text-danger small">{{ $message }}</div>@enderror
                <small class="text-muted">
                    Usado só no Kea, independente do dhcpd.conf. Objeto JSON com chaves do <code>Dhcp4</code>
                    (ex.: <code>valid-lifetime</code>, <code>authoritative</code>, <code>option-data</code>, <code>client-classes</code>).
                    Cada chave substitui a gerada pelo sistema (interfaces, lease-database, control-socket, loggers).
                </small>
            </div>
            <button type="submit" class="btn btn-primary">Salvar</button>
        </form>
    </div>
</div>
@endsection
