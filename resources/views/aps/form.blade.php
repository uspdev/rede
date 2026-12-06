@extends('main')

@section('content')
@php
    $editando = $ap->exists;
    $acao = $editando ? route('aps.update', ['ap' => $ap]) : route('aps.store', ['predio' => $predio]);
    $grupoTr = fn ($item) => ($item->rack->telecomRoom?->nome ? $item->rack->telecomRoom->nome . ' · ' : '') . 'Rack ' . $item->rack->nome;
@endphp
<div class="card">
    <div class="card-header bg-usp">
        <span class="h4 mb-0 text-dark"><i class="fas fa-wifi"></i> {{ $editando ? 'Editar AP ' . $ap->nome : 'Novo AP' }} <small class="text-muted">· {{ $predio->nome }}</small></span>
    </div>
    <div class="card-body">
        <form action="{{ $acao }}" method="POST" style="max-width: 820px;">
            @csrf
            @if($editando) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="nome">Nome *</label>
                    <input type="text" class="form-control" id="nome" name="nome" value="{{ old('nome', $ap->nome) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="patrimonio">Patrimônio</label>
                    <input type="text" class="form-control" id="patrimonio" name="patrimonio" maxlength="30" placeholder="008.0874793"
                           value="{{ old('patrimonio', $ap->patrimonio) }}" title="Identificação/patrimônio, normalmente no formato 008.0874793">
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="tipo_ap_id">Tipo de AP *</label>
                    <select class="form-select" id="tipo_ap_id" name="tipo_ap_id" required>
                        @foreach($tipos as $tipo)
                            <option value="{{ $tipo->id }}" @selected((int) old('tipo_ap_id', $ap->tipo_ap_id) === $tipo->id)>{{ $tipo->fabricante }} {{ $tipo->nome }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <h3 class="h6 mt-4 mb-2 border-bottom pb-1"><i class="fas fa-network-wired text-secondary"></i> Cabeamento</h3>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="patch_panel_id">Patch panel</label>
                    <select class="form-select" id="patch_panel_id" name="patch_panel_id">
                        <option value="">— não informado —</option>
                        @foreach($patchPanels->groupBy($grupoTr) as $grupo => $pps)
                            <optgroup label="{{ $grupo }}">
                                @foreach($pps as $pp)
                                    <option value="{{ $pp->id }}" data-portas="{{ $pp->qtde_portas }}" @selected((int) old('patch_panel_id', $ap->patch_panel_id) === $pp->id)>{{ $pp->nome }} ({{ $pp->qtde_portas }} portas)</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="porta_patch_panel">Porta do patch panel</label>
                    <input type="number" class="form-control" id="porta_patch_panel" name="porta_patch_panel" min="1" value="{{ old('porta_patch_panel', $ap->porta_patch_panel) }}">
                    <div class="form-text" id="info-porta-pp"></div>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="network_switch_id">Switch</label>
                    <select class="form-select" id="network_switch_id" name="network_switch_id">
                        <option value="">— pelo patch cord da porta / não informado —</option>
                        @foreach($switches->groupBy($grupoTr) as $grupo => $sws)
                            <optgroup label="{{ $grupo }}">
                                @foreach($sws as $sw)
                                    <option value="{{ $sw->id }}" @selected((int) old('network_switch_id', $ap->network_switch_id) === $sw->id)>{{ $sw->hostname }} ({{ (int) ($sw->modeloSwitch?->qtde_portas ?: 24) }} portas)</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="porta_switch">Porta do switch</label>
                    <input type="number" class="form-control" id="porta_switch" name="porta_switch" min="1" value="{{ old('porta_switch', $ap->porta_switch) }}">
                </div>
            </div>
            <div class="form-text">Se a porta do patch panel já tem patch cord para um switch, deixe o switch em branco: ele é preenchido pelo patch cord.</div>

            <h3 class="h6 mt-4 mb-2 border-bottom pb-1"><i class="fas fa-broadcast-tower text-secondary"></i> Rádio e instalação</h3>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label" for="canal_2g">Canal 2,4 GHz</label>
                    <select class="form-select" id="canal_2g" name="canal_2g">
                        <option value="">—</option>
                        <option value="0" @selected((string) old('canal_2g', $ap->canal_2g) === '0')>Automático</option>
                        @foreach(\App\Models\TipoAp::CANAIS_2G as $c)
                            <option value="{{ $c }}" @selected((string) old('canal_2g', $ap->canal_2g) === (string) $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="largura_2g">Largura 2,4 GHz</label>
                    <select class="form-select" id="largura_2g" name="largura_2g">
                        <option value="">—</option>
                        @foreach(\App\Models\TipoAp::LARGURAS_2G as $l)
                            <option value="{{ $l }}" @selected((string) old('largura_2g', $ap->largura_2g) === (string) $l)>{{ $l }} MHz</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="canal_5g">Canal 5 GHz</label>
                    <select class="form-select" id="canal_5g" name="canal_5g">
                        <option value="">—</option>
                        <option value="0" @selected((string) old('canal_5g', $ap->canal_5g) === '0')>Automático</option>
                        @foreach(\App\Models\TipoAp::CANAIS_5G as $c)
                            <option value="{{ $c }}" @selected((string) old('canal_5g', $ap->canal_5g) === (string) $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="largura_5g">Largura 5 GHz</label>
                    <select class="form-select" id="largura_5g" name="largura_5g">
                        <option value="">—</option>
                        @foreach(\App\Models\TipoAp::LARGURAS_5G as $l)
                            <option value="{{ $l }}" @selected((string) old('largura_5g', $ap->largura_5g) === (string) $l)>{{ $l }} MHz</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="ajuste_potencia">Potência</label>
                    <select class="form-select" id="ajuste_potencia" name="ajuste_potencia">
                        @foreach(\App\Models\Ap::AJUSTES_POTENCIA as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected((float) old('ajuste_potencia', $ap->ajuste_potencia) == $valor)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="altura">Altura (m)</label>
                    <input type="number" step="0.1" class="form-control" id="altura" name="altura" value="{{ old('altura', $ap->altura) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Montagem</label>
                    <div>
                        @foreach(\App\Models\Ap::MONTAGENS as $valor => $rotulo)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="montagem" id="montagem_{{ $valor }}" value="{{ $valor }}" @checked(old('montagem', $ap->montagem) === $valor)>
                                <label class="form-check-label" for="montagem_{{ $valor }}">{{ $rotulo }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-6" id="grupo-azimute">
                    <label class="form-label" for="azimute">Para onde o AP está virado</label>
                    <div class="d-flex align-items-start gap-3">
                        @include('partials.seletor-azimute', ['input' => 'azimute'])
                        <div style="width: 110px;">
                            <div class="input-group input-group-sm">
                                <input type="number" class="form-control" id="azimute" name="azimute" min="0" max="359" value="{{ old('azimute', $ap->azimute) }}">
                                <span class="input-group-text">°</span>
                            </div>
                            <div class="form-text">0° = topo da planta, sentido horário. Só vale para AP na parede.</div>
                        </div>
                    </div>
                    <div class="form-text">Também dá para girar o AP direto no mapa de cobertura.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="comentario">Comentário</label>
                    <input type="text" class="form-control" id="comentario" name="comentario" maxlength="255" value="{{ old('comentario', $ap->comentario) }}">
                </div>
            </div>
            <div class="form-text mt-2">A posição na planta é definida no <strong>mapa de cobertura</strong> (aba Wi-Fi do prédio): arraste o AP para o lugar dele.</div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('predios.wifi', ['predio' => $predio]) }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn {{ $editando ? 'btn-primary' : 'btn-success' }}">{{ $editando ? 'Atualizar' : 'Salvar' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('javascripts_bottom')
<script>
(function () {
    const CABOS = @json($cabos);
    const SALAS = @json($salasPortas);
    const pp = document.getElementById('patch_panel_id');
    const ppPorta = document.getElementById('porta_patch_panel');
    const info = document.getElementById('info-porta-pp');
    const sw = document.getElementById('network_switch_id');
    const swPorta = document.getElementById('porta_switch');

    // Mostra a sala e o patch cord da porta escolhida; preenche o switch pelo patch cord
    function atualizar(preencher) {
        const opt = pp.options[pp.selectedIndex];
        ppPorta.max = opt && opt.dataset.portas ? opt.dataset.portas : '';
        const chave = `${pp.value}:${ppPorta.value}`;
        const cabo = CABOS[chave], sala = SALAS[chave];
        const partes = [];
        if (sala) partes.push(`Sala/ambiente: ${sala}`);
        if (cabo) partes.push(`patch cord para ${cabo.nome}, porta ${cabo.porta}`);
        info.textContent = pp.value && ppPorta.value ? (partes.join(' · ') || 'Porta sem sala e sem patch cord.') : '';
        if (preencher && cabo) { sw.value = cabo.sw; swPorta.value = cabo.porta; }
    }
    pp.addEventListener('change', () => atualizar(true));
    ppPorta.addEventListener('input', () => atualizar(true));
    atualizar(false);

    // Azimute só faz sentido com o AP na parede
    const az = document.getElementById('grupo-azimute');
    const montagem = () => document.querySelector('input[name=montagem]:checked')?.value;
    const altura = document.getElementById('altura');
    document.querySelectorAll('input[name=montagem]').forEach(r => r.addEventListener('change', () => {
        az.style.opacity = montagem() === 'parede' ? 1 : .45;
        // altura típica de cada montagem (só se ainda estiver no valor típico da outra)
        if (montagem() === 'parede' && Number(altura.value) === 2.8) altura.value = 2.2;
        if (montagem() === 'teto' && Number(altura.value) === 2.2) altura.value = 2.8;
    }));
    az.style.opacity = montagem() === 'parede' ? 1 : .45;
})();
</script>
@endsection
