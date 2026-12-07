@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <span class="h4 mb-0 text-dark"><i class="fas fa-edit"></i> Editar Modelo: {{ $modelo->nome }}</span>
    </div>
    <div class="card-body">
      <form action="/modelo-switches/{{ $modelo->id }}" method="POST">
        @csrf
        @method('PUT')
        <div class="col-md-5">
          <div class="mb-3">
            <label class="form-label">Fabricante *</label>
            <input type="text" name="fabricante" class="form-control" value="{{ old('fabricante', $modelo->fabricante) }}">
          </div>
          <div class="mb-3">
            <label class="form-label">Nome/Modelo *</label>
            <input type="text" name="nome" class="form-control" value="{{ old('nome', $modelo->nome) }}">
          </div>
          <div class="mb-3">
            <label class="form-label">Quantidade de Portas *</label>
            <input type="number" name="qtde_portas" class="form-control" value="{{ old('qtde_portas', $modelo->qtde_portas) }}" min="{{ $emUso['porta'] ?? 1 }}">
            @if($emUso)
                <div class="form-text text-muted small">Mínimo: <strong>{{ $emUso['porta'] }}</strong> — a porta {{ $emUso['porta'] }} {{ $emUso['motivo'] }}.</div>
            @endif
          </div>
          @include('modelo-switches.partials.numeracao', ['valor' => $modelo->numeracao_portas])
          <div class="mb-3 form-check">
            <input type="hidden" name="poe" value="0" />
            <input class="form-check-input" type="checkbox" value="1" name="poe" id="poe" @checked(old('poe', $modelo->poe))>
            <label class="form-check-label" for="poe">
              PoE
            </label>
          </div>
          @include('modelo-switches.partials.redes', ['selecionadas' => $modelo->redes->pluck('id')->all()])
          <div class="d-flex justify-content-end gap-2">
            <a href="/modelo-switches" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Atualizar</button>
          </div>
        </div>
      </form>
    </div>
</div>
@endsection

@section('javascripts_bottom')
@parent
@stack('modelo-redes-js')
@endsection
