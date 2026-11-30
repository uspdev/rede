@extends('main')

@section('content')
<div class="card">
  <div class="card-header bg-usp">
    <span class="h4 mb-0 text-dark"><i class="fas fa-network-wired"></i> Editar Switch: {{ $equipamento->hostname }}</span>
  </div>
  <div class="card-body">
    <div class="col-md-3">
      <form action="{{ route('equipamentos.update', ['equipamento' => $equipamento]) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="mb-3">
          <label class="form-label">Rack *</label>
          <select name="rack_id" class="form-control">
            @foreach($racks as $rack)
              <option value="{{ $rack->id }}" {{ old('rack_id', $equipamento->rack_id) == $rack->id ? 'selected' : '' }}>
                {{ $rack->nome }} ({{ $rack->telecomRoom?->nome ? $rack->telecomRoom->nome . ' · ' : '' }}{{ $rack->predio->nome }})
              </option>
            @endforeach
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Modelo *</label>
          <select name="modelo_switch_id" id="modelo_switch_id" class="form-control">
            <option value="">Selecione um modelo</option>
            @foreach($modelos->groupBy('fabricante') as $fab => $lista)
              <optgroup label="{{ $fab }}">
                @foreach($lista as $m)
                  <option value="{{ $m->id }}" data-portas="{{ $m->qtde_portas }}" data-poe="{{ $m->qtde_portas_poe }}" {{ old('modelo_switch_id', $equipamento->modelo_switch_id) == $m->id ? 'selected' : '' }}>
                    {{ $m->nome }} ({{ $m->qtde_portas }}p{{ $m->qtde_portas_poe > 0 ? ', '.$m->qtde_portas_poe.' PoE' : '' }})
                  </option>
                @endforeach
              </optgroup>
            @endforeach
          </select>
          <div id="info-modelo" class="form-text text-muted"></div>
        </div>
        <div class="mb-3">
          <label class="form-label">Hostname *</label>
          <input type="text" name="hostname" class="form-control" value="{{ old('hostname', $equipamento->hostname) }}">
        </div>
        <div class="mb-3">
          <label class="form-label">IP *</label>
          <input type="text" name="ip" class="form-control" value="{{ old('ip', $equipamento->ip) }}">
        </div>
        <div class="mb-3">
          <label class="form-label">Comentário</label>
          <textarea name="comentario" class="form-control" rows="2">{{ old('comentario', $equipamento->comentario) }}</textarea>
        </div>
        <div class="d-flex justify-content-end gap-2">
          <a href="{{ url()->previous() }}" class="btn btn-secondary">Cancelar</a>
          <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Atualizar</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('javascripts_bottom')
<script>
document.getElementById('modelo_switch_id').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    const portas = opt.getAttribute('data-portas');
    const poe = opt.getAttribute('data-poe');
    document.getElementById('info-modelo').textContent = portas
        ? `Este modelo possui ${portas} portas${poe > 0 ? ' sendo ' + poe + ' com PoE' : ''}.`
        : '';
});
document.getElementById('modelo_switch_id').dispatchEvent(new Event('change'));
</script>
@endsection
