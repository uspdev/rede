@extends('main')

@section('content')
@php
    $editando = $equipamento->exists;
    $ativoAtual = (bool) old('ativo', $editando ? $equipamento->ativo : true);
    $redeAtual = old('rede_id', $equipamento->rede_id);
    $tiposAtuais = collect(old('tipos', $editando ? $equipamento->tipos->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
@endphp
<style>
    .eq-form .eq-secao { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #6c757d;
                         margin-bottom: .9rem; display: flex; align-items: center; gap: .5rem; }
    .eq-form .eq-secao::after { content: ''; flex: 1; border-top: 1px solid #e9ecef; }
    .eq-form label { font-weight: 600; font-size: .9rem; margin-bottom: .3rem; }
    .eq-form .eq-mac { font-family: SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: .04em; text-transform: uppercase; }
    .eq-form .eq-painel { background: #f8f9fb; border: 1px solid #e3e7ee; border-radius: .6rem; padding: 1.1rem 1.1rem .6rem; height: 100%; }
    .eq-form .eq-ip { font-family: SFMono-Regular, Menlo, Consolas, monospace; font-size: 1.05rem; }
    .eq-form .eq-ip.eq-sugerido { background: #f0f9f2; border-color: #8fd19e; }
    .eq-form .eq-info { display: grid; grid-template-columns: auto 1fr; gap: .2rem .9rem; font-size: .83rem; background: #fff;
                        border: 1px dashed #d5dbe3; border-radius: .45rem; padding: .6rem .8rem; margin-top: .25rem; }
    .eq-form .eq-info dt { color: #6c757d; font-weight: 500; }
    .eq-form .eq-info dd { margin: 0; font-family: SFMono-Regular, Menlo, Consolas, monospace; }
    .eq-form .eq-livres-barra { height: 6px; border-radius: 3px; background: #e9ecef; overflow: hidden; margin-top: .3rem; }
    .eq-form .eq-livres-barra > div { height: 100%; background: #37b24d; transition: width .3s; }
    .eq-form .eq-desativado { background: #fff4e6; border: 1px solid #ffd8a8; color: #a6501b; border-radius: .45rem; padding: .6rem .8rem; font-size: .85rem; }
    .eq-form .select2-container .select2-selection--single { height: calc(1.5em + .75rem + 2px); border-color: #ced4da; }
    .eq-form .select2-container .select2-selection--single .select2-selection__rendered { line-height: calc(1.5em + .75rem); }
    .eq-form .select2-container .select2-selection--single .select2-selection__arrow { height: calc(1.5em + .75rem); }
    .eq-form .is-invalid + .select2-container .select2-selection { border-color: #dc3545; }
    .eq-form .select2-container .select2-selection--multiple { min-height: calc(1.5em + .75rem + 2px); border-color: #ced4da; }
</style>

<div class="card shadow-sm eq-form">
    <div class="card-header bg-usp d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="h4 mb-0 text-dark">
            <i class="fas fa-desktop"></i>
            @if($editando)
                Editar equipamento <code class="text-dark">{{ $equipamento->macaddress }}</code>
            @else
                Novo equipamento
            @endif
        </span>
        <a href="{{ $editando ? route('equipamentos.show', $equipamento) : route('equipamentos.index') }}" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>
    </div>

    <form action="{{ $editando ? route('equipamentos.update', $equipamento) : route('equipamentos.store') }}" method="POST" novalidate>
        @csrf
        @if($editando) @method('PUT') @endif

        <div class="card-body">
            <div class="row g-4">
                {{-- Identificação --}}
                <div class="col-lg-7">
                    <div class="eq-secao"><i class="fas fa-fingerprint"></i> Identificação</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="macaddress">MAC address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-ethernet"></i></span></div>
                                <input type="text" class="form-control eq-mac @error('macaddress') is-invalid @enderror" id="macaddress" name="macaddress"
                                       value="{{ old('macaddress', $equipamento->macaddress) }}" placeholder="00:45:8A:AA:90:88" maxlength="17" autocomplete="off" required autofocus>
                                @error('macaddress')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <small class="text-muted">Pode colar com hífen, ponto ou sem separador: ele é ajustado.</small>
                        </div>
                        <div class="col-md-6">
                            <label for="patrimonio">Patrimônio</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-tag"></i></span></div>
                                <input type="text" class="form-control @error('patrimonio') is-invalid @enderror" id="patrimonio" name="patrimonio"
                                       value="{{ old('patrimonio', $equipamento->patrimonio) }}" placeholder="008.048742" autocomplete="off">
                                @error('patrimonio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="tipos">Tipo</label>
                            <select class="form-control @error('tipos') is-invalid @enderror @error('tipos.*') is-invalid @enderror" id="tipos" name="tipos[]" autocomplete="off">
                                <option value="">— sem tipo —</option>
                                @foreach($tiposEquipamento as $tipo)
                                    <option value="{{ $tipo->id }}" @selected($tiposAtuais->contains($tipo->id))>{{ $tipo->nome }}</option>
                                @endforeach
                            </select>
                            @error('tipos')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            @error('tipos.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            <small class="text-muted">
                                Um tipo por equipamento (ex.: Impressora, Desktop).
                                @if($tiposEquipamento->isEmpty())
                                    Nenhum tipo cadastrado ainda.
                                @endif
                                @can('admin')
                                    <a href="{{ route('tipos-equipamento.index') }}" target="_blank">Gerenciar tipos</a>
                                @endcan
                            </small>
                        </div>
                        <div class="col-12">
                            <label for="local">Local</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span></div>
                                <input type="text" class="form-control @error('local') is-invalid @enderror" id="local" name="local"
                                       value="{{ old('local', $equipamento->local) }}" placeholder="Ex.: Sala 10 - Prédio da Administração">
                                @error('local')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="descricao">Descrição</label>
                            <textarea class="form-control @error('descricao') is-invalid @enderror" id="descricao" name="descricao" rows="6"
                                      placeholder="Modelo, número de série, observações...">{{ old('descricao', $equipamento->descricao) }}</textarea>
                            @error('descricao')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                {{-- Rede e IP --}}
                <div class="col-lg-5">
                    <div class="eq-painel">
                        <div class="eq-secao"><i class="fas fa-sitemap"></i> Rede e IP</div>

                        @can('admin')
                            <div class="custom-control custom-switch mb-3">
                                <input type="hidden" name="ativo" value="0">
                                <input type="checkbox" class="custom-control-input" id="ativo" name="ativo" value="1" @checked($ativoAtual)>
                                <label class="custom-control-label" for="ativo">Ativo <small class="text-muted fw-normal">(recebe IP e vai para o DHCP)</small></label>
                            </div>
                        @else
                            {{-- administrador de rede não desativa equipamentos --}}
                            <input type="hidden" name="ativo" value="1">
                        @endcan

                        <div id="eq-desativado" class="eq-desativado mb-3" style="display: none;">
                            <i class="fas fa-power-off"></i> Desativado: fica <strong>sem rede e sem IP</strong> e sai do DHCP.
                        </div>

                        <div class="campo-alocacao">
                            <div class="mb-3">
                                <label for="rede_id">Rede <span class="text-danger">*</span></label>
                                <select class="form-control @error('rede_id') is-invalid @enderror" id="rede_id" name="rede_id" autocomplete="off">
                                    <option value="">Escolha uma rede</option>
                                    @foreach($redes->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE) as $rede)
                                        <option value="{{ $rede->id }}" @selected((string) $redeAtual === (string) $rede->id)>{{ $rede->nome }} — {{ $rede->iprede }}/{{ $rede->cidr }}</option>
                                    @endforeach
                                </select>
                                @error('rede_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>

                            {{-- rede de switches (associada a um modelo de switch): o modelo é obrigatório --}}
                            @php $modeloAtual = (string) old('modelo_switch_id', $equipamento->modelo_switch_id); @endphp
                            <div class="mb-3" id="campo-modelo-switch" style="display: none;">
                                <label for="modelo_switch_id"><i class="fas fa-network-wired text-muted"></i> Modelo do switch <span class="text-danger">*</span></label>
                                <select class="form-control @error('modelo_switch_id') is-invalid @enderror" id="modelo_switch_id" name="modelo_switch_id" autocomplete="off">
                                    <option value="">Escolha o modelo</option>
                                    @foreach($modelosSwitch as $m)
                                        <option value="{{ $m->id }}" data-redes="{{ $m->redes->pluck('id')->join(',') }}" @selected($modeloAtual === (string) $m->id)>
                                            {{ trim($m->fabricante . ' ' . $m->nome) }} ({{ $m->qtde_portas }} portas{{ $m->poe ? ', PoE' : '' }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('modelo_switch_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <small class="text-muted">Rede de switches. Ao cadastrar o switch no rack, ele já vem com este modelo.</small>
                                @if($ligacao)
                    @php $rackAtual = (string) old('rack_id', $equipamento->rack_id); @endphp
                    <div class="mt-3">
                        <label for="rack_id"><i class="fas fa-server text-muted"></i> Rack <span class="text-muted font-weight-normal">(opcional: se o switch já tiver um rack destinado)</span></label>
                        <select name="rack_id" id="rack_id" class="form-control @error('rack_id') is-invalid @enderror">
                            <option value="">— sem rack —</option>
                            @foreach(collect($ligacao['racks'])->groupBy('local') as $local => $lista)
                                <optgroup label="{{ $local ?: 'sem prédio' }}">
                                    @foreach($lista as $r)
                                        <option value="{{ $r['id'] }}" @selected($rackAtual === (string) $r['id'])>Rack {{ $r['nome'] }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('rack_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        @if($equipamento->exists && $equipamento->networkSwitch)
                            <small class="text-muted">Este equipamento é switch: trocar o rack aqui move o switch para o novo rack.</small>
                        @else
                            <small class="text-muted">Ao salvar, o switch já entra neste rack (aparece no desenho do rack).</small>
                        @endif
                    </div>
                                @endif
                            </div>

                            {{-- rede de APs (associada a um tipo de AP): o tipo é obrigatório --}}
                            @php $tipoApAtual = (string) old('tipo_ap_id', $equipamento->tipo_ap_id); @endphp
                            <div class="mb-3" id="campo-tipo-ap" style="display: none;">
                                <label for="tipo_ap_id"><i class="fas fa-wifi text-muted"></i> Tipo de AP <span class="text-danger">*</span></label>
                                <select class="form-control @error('tipo_ap_id') is-invalid @enderror" id="tipo_ap_id" name="tipo_ap_id" autocomplete="off">
                                    <option value="">Escolha o tipo de AP</option>
                                    @foreach($tiposAp as $t)
                                        <option value="{{ $t->id }}" data-redes="{{ $t->redes->pluck('id')->join(',') }}" @selected($tipoApAtual === (string) $t->id)>{{ trim($t->fabricante . ' ' . $t->nome) }}</option>
                                    @endforeach
                                </select>
                                @error('tipo_ap_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <small class="text-muted">Rede de APs.</small>
                                @include('equipamentos.partials.ap-local')
                            </div>

                            <div class="mb-2">
                                <label for="ip">IP</label>
                                <div class="input-group">
                                    <input type="text" class="form-control eq-ip @error('ip') is-invalid @enderror" id="ip" name="ip"
                                           value="{{ old('ip', $equipamento->ip) }}" placeholder="escolha a rede" autocomplete="off" inputmode="decimal">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" id="btn-proximo-ip" title="Usar o próximo IP livre da rede" disabled>
                                            <i class="fas fa-magic"></i> Próximo livre
                                        </button>
                                    </div>
                                    @error('ip')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <small class="text-muted" id="ip-ajuda">Ao escolher a rede, o próximo IP livre é sugerido. Dá para trocar por outro livre da faixa.</small>
                            </div>

                            <dl class="eq-info" id="eq-info" style="display: none;">
                                <dt>Faixa</dt><dd id="info-faixa"></dd>
                                <dt>Utilizáveis</dt><dd id="info-intervalo"></dd>
                                <dt>Gateway</dt><dd id="info-gateway"></dd>
                                <dt>VLAN</dt><dd id="info-vlan"></dd>
                                <dt>IPs livres</dt>
                                <dd>
                                    <span id="info-livres"></span>
                                    <div class="eq-livres-barra"><div id="info-barra"></div></div>
                                </dd>
                            </dl>
                        </div>

                        {{-- ligação física: os patch panels e switches dependem dos prédios da rede escolhida --}}
                        @if($ligacao || $equipamento->patch_panel_id || $equipamento->network_switch_id)
                            @include('equipamentos.partials.ligacao-form')
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2 bg-white">
            <a href="{{ $editando ? route('equipamentos.show', $equipamento) : route('equipamentos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" class="btn {{ $editando ? 'btn-primary' : 'btn-success' }} px-4">
                <i class="fas fa-check"></i> {{ $editando ? 'Salvar alterações' : 'Cadastrar equipamento' }}
            </button>
        </div>
    </form>
</div>
@endsection

@section('javascripts_bottom')
@parent
<script>
(function () {
    const URL_PROXIMO = @json(route('equipamentos.proximo-ip'));
    const URL_VERIFICAR = @json(route('equipamentos.verificar-ip'));
    const EQUIPAMENTO_ID = @json($editando ? $equipamento->id : null);
    // rede e IP originais (na edição, voltar para a rede original devolve o IP que ele já tem)
    const REDE_ORIGINAL = @json($editando ? (string) $equipamento->rede_id : null);
    const IP_ORIGINAL = @json($editando ? $equipamento->ip : null);

    const ativo = document.getElementById('ativo');
    const rede = document.getElementById('rede_id');
    const ip = document.getElementById('ip');
    const btnProximo = document.getElementById('btn-proximo-ip');
    const ajuda = document.getElementById('ip-ajuda');
    const info = document.getElementById('eq-info');
    const mac = document.getElementById('macaddress');
    let sugestao = null;

    // ---- MAC: aceita 00-45-8a..., 0045.8aaa.9088 ou 00458aaa9088 e escreve 00:45:8A:AA:90:88
    function normalizarMac() {
        const hex = mac.value.replace(/[^0-9a-f]/gi, '').toUpperCase();
        if (hex.length === 12) mac.value = hex.match(/.{2}/g).join(':');
        else mac.value = mac.value.toUpperCase();
    }
    mac.addEventListener('blur', normalizarMac);
    mac.addEventListener('paste', () => setTimeout(normalizarMac, 0));
    mac.form.addEventListener('submit', normalizarMac);

    // ---- Rede: busca o próximo IP livre e o resumo da rede
    async function consultarRede(preencher) {
        const id = rede.value;
        btnProximo.disabled = !id;
        if (!id) {
            info.style.display = 'none';
            ip.placeholder = 'escolha a rede';
            return;
        }
        ip.placeholder = 'buscando…';
        try {
            const r = await fetch(`${URL_PROXIMO}?rede_id=${encodeURIComponent(id)}`, { headers: { 'Accept': 'application/json' } });
            if (!r.ok) throw new Error();
            const d = await r.json();
            sugestao = d.ip;

            document.getElementById('info-faixa').textContent = d.faixa;
            document.getElementById('info-intervalo').textContent = d.primeiro && d.ultimo ? `${d.primeiro} – ${d.ultimo}` : '—';
            document.getElementById('info-gateway').textContent = d.gateway || '—';
            document.getElementById('info-vlan').textContent = d.vlan || '—';
            document.getElementById('info-livres').textContent = d.livres.toLocaleString('pt-BR') + (d.dhcp ? '' : ' · rede fora do DHCP');
            const partes = d.faixa.split('/');
            const total = Math.max(1, Math.pow(2, 32 - Number(partes[1])) - 2);
            document.getElementById('info-barra').style.width = Math.min(100, d.livres / total * 100) + '%';
            info.style.display = '';

            if (preencher) {
                if (REDE_ORIGINAL && id === REDE_ORIGINAL && IP_ORIGINAL) {
                    ip.value = IP_ORIGINAL;                 // voltou para a rede que ele já tinha
                    marcar(false, 'IP atual do equipamento nesta rede.');
                } else if (d.ip) {
                    ip.value = d.ip;
                    marcar(true, 'Próximo IP livre desta rede. Dá para trocar por outro livre da faixa.', 'livre');
                } else {
                    ip.value = '';
                    marcar(false, 'Esta rede não tem mais IPs livres.');
                }
            }
            ip.placeholder = d.ip || 'sem IP livre';
        } catch (e) {
            ip.placeholder = 'automático';
            marcar(false, 'Não foi possível consultar a rede agora. Em branco, o próximo IP livre é usado ao salvar.');
        }
    }

    // estado: null (neutro), 'livre' ou 'ocupado'; link: {rotulo, url} do equipamento que já usa o IP
    function marcar(sugerido, texto, estado = null, link = null) {
        verificacao++;                              // descarta respostas de verificações anteriores
        clearTimeout(timerVerificar);
        mostrar(sugerido, texto, estado, link);
    }

    function mostrar(sugerido, texto, estado, link) {
        ip.classList.toggle('eq-sugerido', sugerido);
        ip.classList.toggle('is-valid', estado === 'livre' && !sugerido);
        ip.classList.toggle('is-invalid', estado === 'ocupado');
        ajuda.className = estado === 'ocupado' ? 'text-danger' : estado === 'livre' ? 'text-success' : 'text-muted';
        ajuda.textContent = '';
        if (estado) {
            const icone = document.createElement('i');
            icone.className = 'fas ' + (estado === 'livre' ? 'fa-check-circle' : 'fa-exclamation-triangle') + ' mr-1';
            ajuda.appendChild(icone);
        }
        ajuda.appendChild(document.createTextNode(texto));
        if (link) {
            const a = document.createElement('a');
            a.href = link.url;
            a.target = '_blank';
            a.className = 'ml-1';
            a.textContent = 'ver equipamento';
            ajuda.appendChild(a);
        }
    }

    // ---- IP digitado: confere no servidor se é da faixa e se está livre
    let verificacao = 0, timerVerificar = null;
    async function verificarIp() {
        const n = ++verificacao;
        const valor = ip.value.trim();
        if (!rede.value) return;
        if (REDE_ORIGINAL && rede.value === REDE_ORIGINAL && valor === IP_ORIGINAL) {
            return mostrar(false, 'IP atual do equipamento nesta rede.', null, null);
        }
        if (valor && !/^\d{1,3}(\.\d{1,3}){3}$/.test(valor)) {
            return mostrar(false, 'Digite o IP completo, ex.: 10.84.0.50', null, null);
        }
        mostrar(false, 'Verificando…', null, null);
        try {
            const params = new URLSearchParams({ rede_id: rede.value, ip: valor });
            if (EQUIPAMENTO_ID) params.set('ignorar', EQUIPAMENTO_ID);
            const r = await fetch(`${URL_VERIFICAR}?${params}`, { headers: { 'Accept': 'application/json' } });
            if (!r.ok) throw new Error();
            const d = await r.json();
            if (n !== verificacao) return;          // já digitou outra coisa
            if (!valor) return mostrar(false, d.motivo, null, null);
            mostrar(valor === sugestao, d.motivo, d.livre ? 'livre' : 'ocupado', d.ocupante || null);
        } catch (e) {
            if (n === verificacao) mostrar(false, 'Não foi possível verificar o IP agora; ele é conferido ao salvar.', null, null);
        }
    }

    ip.addEventListener('input', () => {
        ip.classList.remove('eq-sugerido');
        clearTimeout(timerVerificar);
        timerVerificar = setTimeout(verificarIp, 350);
    });
    btnProximo.addEventListener('click', () => {
        if (sugestao) { ip.value = sugestao; marcar(true, 'Próximo IP livre desta rede.', 'livre'); }
    });

    // select2 dispara o "change" do jQuery.
    // Criado no document ready, DEPOIS do script do tema da USP: o tema roda $('.select2').select2()
    // no ready e, se o nosso já existisse, pegaria o <span class="select2 ..."> que ele gera e
    // criaria por cima um segundo select2 vazio ("Selecione" / "Nenhum resultado encontrado").
    if (window.jQuery && jQuery.fn.select2) {
        jQuery(function () {
            jQuery(rede).select2({ language: 'pt-BR', width: '100%', placeholder: 'Escolha uma rede' })
                .on('change', () => consultarRede(true));
            jQuery('#tipos').select2({ language: 'pt-BR', width: '100%', placeholder: '— sem tipo —', allowClear: true });
        });
    } else {
        rede.addEventListener('change', () => consultarRede(true));
    }
    // ---- Modelo do switch: só para rede associada a modelo de switch, e só os modelos dessa rede
    const campoModelo = document.getElementById('campo-modelo-switch');
    const modeloSel = document.getElementById('modelo_switch_id');
    function atualizarModelo() {
        const id = rede.value;
        let algum = false;
        for (const o of modeloSel.options) {
            if (!o.value) continue;
            const serve = !!id && o.dataset.redes.split(',').includes(id);
            o.hidden = o.disabled = !serve;
            if (serve) algum = true;
            if (!serve && o.selected) modeloSel.value = '';
        }
        campoModelo.style.display = algum ? '' : 'none';
        modeloSel.disabled = !algum;                 // fora de rede de switches, nem vai no formulário
        const rackSel = document.getElementById('rack_id');
        if (rackSel) rackSel.disabled = !algum;      // rack: só para switch (fora disso fica sem rack)
        // um modelo só: já vem escolhido
        const visiveis = [...modeloSel.options].filter(o => o.value && !o.disabled);
        if (algum && visiveis.length === 1 && !modeloSel.value) modeloSel.value = visiveis[0].value;
    }
    if (window.jQuery) jQuery(rede).on('change', atualizarModelo); else rede.addEventListener('change', atualizarModelo);
    atualizarModelo();

    // ---- Tipo de AP e bloco "Access point": só para rede associada a tipo de AP
    const campoTipoAp = document.getElementById('campo-tipo-ap');
    const tipoApSel = document.getElementById('tipo_ap_id');
    function atualizarTipoAp() {
        const id = rede.value;
        let algum = false;
        for (const o of tipoApSel.options) {
            if (!o.value) continue;
            const serve = !!id && o.dataset.redes.split(',').includes(id);
            o.hidden = o.disabled = !serve;
            if (serve) algum = true;
            if (!serve && o.selected) tipoApSel.value = '';
        }
        campoTipoAp.style.display = algum ? '' : 'none';
        campoTipoAp.querySelectorAll('input, select').forEach(i => i.disabled = !algum);
        const visiveis = [...tipoApSel.options].filter(o => o.value && !o.disabled);
        if (algum && visiveis.length === 1 && !tipoApSel.value) tipoApSel.value = visiveis[0].value;
        if (window.atualizarApPlanta) window.atualizarApPlanta();
    }
    if (window.jQuery) jQuery(rede).on('change', atualizarTipoAp); else rede.addEventListener('change', atualizarTipoAp);
    // a primeira vez roda depois dos scripts do bloco do AP (fim da página)
    window.atualizarTipoApInicial = atualizarTipoAp;

    // ao abrir: mostra o resumo; no cadastro, já sugere o IP se a rede veio escolhida e o IP está vazio
    // (IP já preenchido, ex.: voltou de um erro de validação, é conferido logo)
    const preencherAoAbrir = rede.value && !ip.value;
    consultarRede(preencherAoAbrir).then(() => { if (!preencherAoAbrir && rede.value && ip.value) verificarIp(); });

    // ---- Ativo / desativado (só admin tem a chave)
    function atualizarAtivo() {
        const ligado = !ativo || ativo.checked;
        document.querySelectorAll('.campo-alocacao').forEach(d => d.style.display = ligado ? '' : 'none');
        document.getElementById('eq-desativado').style.display = ligado ? 'none' : '';
    }
    if (ativo) ativo.addEventListener('change', atualizarAtivo);
    atualizarAtivo();
})();
</script>
@stack('ligacao-js')
<script>if (window.atualizarTipoApInicial) window.atualizarTipoApInicial();</script>
@endsection
