@extends('main')

@section('content')
@php
    $editando = $ap->exists;
    $acao = $editando ? route('aps.update', ['ap' => $ap]) : route('aps.store', ['predio' => $predio]);
@endphp
<div class="card">
    <div class="card-header bg-usp">
        <span class="h4 mb-0 text-dark"><i class="fas fa-wifi"></i> {{ $editando ? 'Editar AP ' . $ap->nome : 'Novo AP' }} <small class="text-muted">· {{ $predio->nome }}</small></span>
    </div>
    <div class="card-body">
        <form action="{{ $acao }}" method="POST" style="max-width: 820px;">
            @csrf
            @if($editando) @method('PUT') @endif

            @php
                $tipoAtual = (int) old('tipo_ap_id', $ap->tipo_ap_id);
                $equipAtual = (int) old('equipamento_id', $ap->equipamento_id);
            @endphp
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="tipo_ap_id">Tipo de AP *</label>
                    <select class="form-select" id="tipo_ap_id" name="tipo_ap_id" required autocomplete="off">
                        @foreach($tipos as $tipo)
                            <option value="{{ $tipo->id }}" @selected($tipoAtual === $tipo->id)>{{ $tipo->fabricante }} {{ $tipo->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="equipamento_id">Equipamento *</label>
                    <input type="search" class="form-control form-control-sm mb-1" id="filtro-equipamento" placeholder="Filtrar por patrimônio, MAC, IP ou local..." autocomplete="off">
                    <select class="form-select" id="equipamento_id" name="equipamento_id" required autocomplete="off">
                        <option value="">— escolha —</option>
                        @foreach($equipamentos as $e)
                            <option value="{{ $e->id }}" data-tipos="{{ implode(',', $e->tipos_ap) }}" @selected($equipAtual === $e->id)>
                                {{ $e->rotulo }}{{ $e->patrimonio ? ' — ' . $e->macaddress : '' }}{{ $e->ip ? ' — ' . $e->ip : '' }}{{ $e->local ? ' — ' . $e->local : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text" id="info-equipamento">Equipamentos das redes do tipo de AP escolhido que ainda não são AP.</div>
                </div>
            </div>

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

@if($ap->exists)
    @include('partials.auditoria', ['model' => $ap])
@endif
@endsection

@section('javascripts_bottom')
<script>
(function () {
    // Só os equipamentos das redes do tipo escolhido (e que batem com o filtro)
    const tipo = document.getElementById('tipo_ap_id');
    const equip = document.getElementById('equipamento_id');
    const filtro = document.getElementById('filtro-equipamento');
    const info = document.getElementById('info-equipamento');
    function filtrarEquipamentos() {
        const q = filtro.value.trim().toLowerCase();
        let visiveis = 0;
        [...equip.options].forEach(o => {
            if (!o.value) return;
            const ok = o.dataset.tipos.split(',').includes(tipo.value) && (!q || o.textContent.toLowerCase().includes(q));
            o.hidden = !ok;
            o.disabled = !o.dataset.tipos.split(',').includes(tipo.value);
            if (ok) visiveis++;
        });
        if (equip.selectedOptions[0]?.disabled) equip.value = '';
        info.textContent = visiveis
            ? `${visiveis} equipamento(s) disponível(is) nas redes deste tipo de AP.`
            : 'Nenhum equipamento disponível: associe redes ao tipo de AP ou cadastre o equipamento na rede.';
    }
    tipo.addEventListener('change', filtrarEquipamentos);
    filtro.addEventListener('input', filtrarEquipamentos);
    filtrarEquipamentos();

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
