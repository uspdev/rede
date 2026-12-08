@extends('main')

@php
    $editando = $switch->exists;
    $equipamentoAtual = (string) old('equipamento_id', $switch->equipamento_id ?? request('equipamento_id'));
    // cadastro a partir de um equipamento: o modelo vem do equipamento
    $equipamentoEscolhido = $equipamentoAtual !== '' ? $equipamentos->firstWhere('id', (int) $equipamentoAtual) : null;
    $modeloAtual = (string) old('modelo_switch_id', $switch->modelo_switch_id ?? request('modelo_switch_id') ?? $equipamentoEscolhido?->modelo_switch_id);
    $rackAtual = (string) old('rack_id', $switch->rack_id ?? $rack_selecionado ?? $equipamentoEscolhido?->rack_id ?? '');
@endphp

@section('content')
<div class="card">
  <div class="card-header bg-usp">
    <span class="h4 mb-0 text-dark"><i class="fas fa-network-wired"></i>
      {{ $editando ? 'Editar Switch: ' . $switch->hostname : 'Cadastrar Novo Switch' }}</span>
  </div>
  <div class="card-body">
    <div class="col-md-5 px-0">
      <form action="{{ $editando ? route('switches.update', ['switch' => $switch]) : route('switches.store') }}" method="POST">
        @csrf
        @if($editando) @method('PUT') @endif

        <div class="mb-3">
          <label class="form-label" for="rack_id">Rack *</label>
          <select name="rack_id" id="rack_id" class="form-control @error('rack_id') is-invalid @enderror">
            <option value="">Selecione um rack</option>
            @foreach($racks as $rack)
              <option value="{{ $rack->id }}" @selected($rackAtual === (string) $rack->id)>
                {{ $rack->nome }} ({{ $rack->telecomRoom?->nome ? $rack->telecomRoom->nome . ' · ' : '' }}{{ $rack->predio->nome }})
              </option>
            @endforeach
          </select>
          @error('rack_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
          <label class="form-label" for="modelo_switch_id">Modelo *</label>
          <select name="modelo_switch_id" id="modelo_switch_id" class="form-control @error('modelo_switch_id') is-invalid @enderror">
            <option value="">Selecione um modelo</option>
            @foreach($modelos->groupBy('fabricante') as $fab => $lista)
              <optgroup label="{{ $fab }}">
                @foreach($lista as $m)
                  <option value="{{ $m->id }}" data-portas="{{ $m->qtde_portas }}" data-poe="{{ $m->poe ? 1 : 0 }}"
                          data-redes="{{ $m->redes->pluck('id')->join(',') }}" data-redes-nomes="{{ $m->redes->pluck('nome')->join(', ') }}"
                          @selected($modeloAtual === (string) $m->id)>
                    {{ $m->nome }} ({{ $m->qtde_portas }}p{{ $m->poe ? ', PoE' : '' }})
                  </option>
                @endforeach
              </optgroup>
            @endforeach
          </select>
          @error('modelo_switch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
          <div id="info-modelo" class="form-text text-muted small"></div>
        </div>

        <div class="mb-3">
          <label class="form-label" for="equipamento_id">Equipamento (patrimônio / IP) *</label>
          <input type="search" id="filtro-equipamento" class="form-control form-control-sm mb-1" placeholder="Filtrar por patrimônio, IP, MAC ou local..." autocomplete="off">
          <select name="equipamento_id" id="equipamento_id" class="form-control @error('equipamento_id') is-invalid @enderror" size="6">
            @foreach($equipamentos as $e)
              <option value="{{ $e->id }}" data-rede="{{ $e->rede_id }}" data-modelo="{{ $e->modelo_switch_id }}" data-rack="{{ $e->rack_id }}" @selected($equipamentoAtual === (string) $e->id)
                      data-busca="{{ mb_strtolower($e->patrimonio . ' ' . $e->ip . ' ' . $e->macaddress . ' ' . $e->local) }}">
                {{ $e->rotulo }} — {{ $e->ip ?: 'sem IP (desativado)' }}{{ $e->modeloSwitch ? ' — ' . $e->modeloSwitch->nome : '' }}{{ $e->local ? ' — ' . $e->local : '' }}
              </option>
            @endforeach
          </select>
          @error('equipamento_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
          <div id="info-equipamento" class="form-text text-muted small">
            O hostname do switch é o patrimônio do equipamento e o IP é o dele. Para trocar o IP, edite o equipamento.
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label" for="comentario">Comentário</label>
          <textarea name="comentario" id="comentario" class="form-control" rows="2">{{ old('comentario', $switch->comentario) }}</textarea>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="{{ url()->previous() }}" class="btn btn-secondary">Cancelar</a>
          <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> {{ $editando ? 'Atualizar' : 'Salvar' }}</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('javascripts_bottom')
@parent
<script>
(function () {
    const modelo = document.getElementById('modelo_switch_id');
    const equipamento = document.getElementById('equipamento_id');
    const rack = document.getElementById('rack_id');
    const filtro = document.getElementById('filtro-equipamento');
    const infoModelo = document.getElementById('info-modelo');
    const ATUAL = @json($editando ? (string) $switch->equipamento_id : null);   // o atual sempre aparece

    // mostra só os equipamentos das redes do modelo que batem com o filtro
    function filtrar() {
        const opt = modelo.options[modelo.selectedIndex];
        const redes = (opt && opt.dataset.redes ? opt.dataset.redes.split(',') : []);
        const semModelo = !opt || !opt.value;
        const termo = filtro.value.trim().toLowerCase();
        let visiveis = 0;
        for (const o of equipamento.options) {
            // sem modelo escolhido: todos; com modelo: os das redes dele cujo modelo é esse (ou ainda sem modelo)
            const daRede = o.value === ATUAL || semModelo
                || (redes.includes(o.dataset.rede) && (!o.dataset.modelo || o.dataset.modelo === modelo.value));
            const ok = daRede && (!termo || o.dataset.busca.includes(termo));
            o.hidden = !ok;
            o.disabled = !daRede;
            if (ok) visiveis++;
            if (!daRede && o.selected) o.selected = false;
        }

        if (!opt || !opt.value) {
            infoModelo.textContent = '';
        } else {
            const portas = opt.dataset.portas, poe = opt.dataset.poe === '1';
            infoModelo.textContent = `${portas} portas${poe ? ', PoE' : ''}. `
                + (redes.length ? `Equipamentos das redes: ${opt.dataset.redesNomes} (${visiveis} disponíveis).`
                                : 'Este modelo ainda não tem redes: associe em Modelos de switch.');
        }
    }

    modelo.addEventListener('change', filtrar);
    // escolheu o equipamento: o modelo (e o rack, se ainda não escolhido) vêm do cadastro dele
    equipamento.addEventListener('change', () => {
        const o = equipamento.options[equipamento.selectedIndex];
        if (o && o.dataset.rack && !rack.value) rack.value = o.dataset.rack;
        if (o && o.dataset.modelo && modelo.value !== o.dataset.modelo) { modelo.value = o.dataset.modelo; filtrar(); }
    });
    filtro.addEventListener('input', filtrar);
    filtrar();
    const sel = equipamento.options[equipamento.selectedIndex];
    if (sel) sel.scrollIntoView({ block: 'nearest' });
})();
</script>
@endsection
