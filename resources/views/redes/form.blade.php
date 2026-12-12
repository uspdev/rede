@extends('main')

@section('content')
@php $editando = $rede->exists; @endphp
<div class="card">
    <div class="card-header bg-usp">
        <span class="h4 mb-0 text-dark"><i class="fas fa-sitemap"></i> {{ $editando ? 'Editar rede ' . $rede->nome : 'Nova rede' }}</span>
    </div>
    <div class="card-body">
        <form action="{{ $editando ? route('redes.update', $rede) : route('redes.store') }}" method="POST" style="max-width: 1000px;">
            @csrf
            @if($editando) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="nome">Nome *</label>
                    <input type="text" class="form-control" id="nome" name="nome" value="{{ old('nome', $rede->nome) }}" placeholder="Departamento de Música" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="iprede">IP da rede *</label>
                    <input type="text" class="form-control" id="iprede" name="iprede" value="{{ old('iprede', $rede->iprede) }}" placeholder="143.107.75.0" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="cidr">CIDR *</label>
                    <input type="number" class="form-control" id="cidr" name="cidr" min="8" max="30" value="{{ old('cidr', $rede->cidr) }}" placeholder="24" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="gateway">Gateway *</label>
                    <input type="text" class="form-control" id="gateway" name="gateway" value="{{ old('gateway', $rede->gateway) }}" placeholder="143.107.75.1" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="vlan">VLAN</label>
                    <input type="number" class="form-control @error('vlan') is-invalid @enderror" id="vlan" name="vlan" min="1" max="4094" value="{{ old('vlan', $rede->vlan) }}" placeholder="1587">
                    @error('vlan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="text-muted">Obrigatória no DHCP: redes da mesma VLAN ficam na mesma shared-network.</small>
                </div>
            </div>

            @php $selecionados = collect(old('predios', $rede->exists ? $rede->predios->pluck('id')->all() : []))->map(fn ($id) => (int) $id); @endphp
            <div class="mt-3">
                <label class="form-label" for="predios">Prédios atendidos</label>
                <select class="form-control @error('predios') is-invalid @enderror @error('predios.*') is-invalid @enderror" id="predios" name="predios[]" multiple autocomplete="off">
                    @foreach($predios as $predio)
                        <option value="{{ $predio->id }}" @selected($selecionados->contains($predio->id))>{{ $predio->nome }}</option>
                    @endforeach
                </select>
                @error('predios')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @error('predios.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <small class="text-muted">Opcional: deixe vazio se a rede não é de nenhum prédio específico.</small>
            </div>

            <fieldset class="border rounded p-3 mt-4">
                <legend class="w-auto px-2 h6 mb-0">Opções do DHCP</legend>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label" for="dns">DNS</label>
                        <input type="text" class="form-control" id="dns" name="dns" value="{{ old('dns', $rede->dns) }}" placeholder="143.107.253.3, 143.107.253.5">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="ntp">NTP</label>
                        <input type="text" class="form-control" id="ntp" name="ntp" value="{{ old('ntp', $rede->ntp) }}" placeholder="143.107.40.8">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="netbios">NetBIOS</label>
                        <input type="text" class="form-control" id="netbios" name="netbios" value="{{ old('netbios', $rede->netbios) }}" placeholder="10.0.0.4">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="ad_domain">Domínio (AD)</label>
                        <input type="text" class="form-control" id="ad_domain" name="ad_domain" value="{{ old('ad_domain', $rede->ad_domain) }}" placeholder="mydomain.usp.br">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label" for="dhcpd_subnet_options">Opções extras da subnet (dhcpd.conf)</label>
                        <textarea class="form-control text-monospace" id="dhcpd_subnet_options" name="dhcpd_subnet_options" rows="3">{{ old('dhcpd_subnet_options', $rede->dhcpd_subnet_options) }}</textarea>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label" for="kea_subnet_options">Opções extras da subnet (Kea, JSON)</label>
                        <textarea class="form-control text-monospace @error('kea_subnet_options') is-invalid @enderror" id="kea_subnet_options" name="kea_subnet_options" rows="3" placeholder='{ "pools": [ { "pool": "10.0.0.10 - 10.0.0.250" } ] }'>{{ old('kea_subnet_options', $rede->kea_subnet_options) }}</textarea>
                        @error('kea_subnet_options')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="text-muted">
                            Objeto JSON somado à subnet no Kea. Sem <code>pools</code>, a subnet só entrega IP aos equipamentos cadastrados
                            (como o <code>deny unknown-clients</code>); para aceitar qualquer aparelho, informe os <code>pools</code>.
                        </small>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="d-block mb-0"><input type="checkbox" class="form-check-input solto" name="active_dhcp" value="1" @checked(old('active_dhcp', $rede->active_dhcp))> Incluir esta rede na configuração do DHCP</label>
                    <label class="d-block mb-0 mt-1"><input type="checkbox" class="form-check-input solto" name="mac_authentication" value="1" @checked(old('mac_authentication', $rede->mac_authentication))> Expor os MAC addresses desta rede no MAC authentication</label>
                    <small class="text-muted">Os MACs dos equipamentos ativos da rede (e das interfaces adicionais) entram na lista de MACs autorizados.</small>
                </div>
            </fieldset>

            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Salvar</button>
                <a href="{{ $editando ? route('redes.show', $rede) : route('redes.index') }}" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection

@section('javascripts_bottom')
<script>
// Criado no ready, depois do script do tema da USP (ver equipamentos/form)
jQuery(function () {
    if (jQuery.fn.select2) {
        jQuery('#predios').select2({ language: 'pt-BR', width: '100%', placeholder: 'Nenhum prédio', closeOnSelect: false });
    }
});
</script>
@endsection
