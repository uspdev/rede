@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <span class="h4 mb-0 text-dark"><i class="fas fa-cog"></i> Configurações do DHCP</span>
    </div>
    <div class="card-body">
        <h2 class="h6">Gerar configuração</h2>
        <p class="small text-muted mb-2">Redes marcadas para o DHCP, com IP fixo para cada equipamento (MAC address).</p>
        <div class="d-flex gap-2 mb-2">
            <a href="{{ route('config.dhcpd') }}" target="_blank" class="btn btn-success"><i class="fas fa-file-alt"></i> dhcpd.conf (ISC)</a>
            <a href="{{ route('config.kea') }}" target="_blank" class="btn btn-info"><i class="fas fa-file-code"></i> Kea (JSON)</a>
        </div>
        <p class="small mb-4">
            Servidores DHCP baixam a configuração pela API:
            <code>curl -s -X POST -d consumer_deploy_key=CHAVE {{ url('/api/dhcpd.conf') }}</code> (ou <code>/api/kea</code>).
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
                <small class="text-muted">As linhas <code>option nome valor;</code> também vão para o <code>option-data</code> global do Kea.</small>
            </div>
            <div class="mb-3">
                <label class="form-label" for="shared_network">shared-networks (além da default)</label>
                <input type="text" class="form-control" id="shared_network" name="shared_network" value="{{ old('shared_network', $sharedNetwork) }}" placeholder="labs, externos">
                <small class="text-muted">Por padrão todas as subnets ficam na shared-network <code>default</code>. Separe as outras por vírgula.</small>
            </div>
            <button type="submit" class="btn btn-primary">Salvar</button>
        </form>
    </div>
</div>
@endsection
