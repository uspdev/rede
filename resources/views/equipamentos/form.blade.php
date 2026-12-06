@extends('main')

@section('content')
@php $editando = $equipamento->exists; @endphp
<div class="card">
    <div class="card-header bg-usp">
        <span class="h4 mb-0 text-dark"><i class="fas fa-desktop"></i> {{ $editando ? 'Editar equipamento ' . $equipamento->macaddress : 'Novo equipamento' }}</span>
    </div>
    <div class="card-body">
        <form action="{{ $editando ? route('equipamentos.update', $equipamento) : route('equipamentos.store') }}" method="POST" style="max-width: 900px;">
            @csrf
            @if($editando) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="macaddress">MAC address *</label>
                    <input type="text" class="form-control" id="macaddress" name="macaddress" value="{{ old('macaddress', $equipamento->macaddress) }}" placeholder="00:45:8A:AA:90:88" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="patrimonio">Patrimônio</label>
                    <input type="text" class="form-control" id="patrimonio" name="patrimonio" value="{{ old('patrimonio', $equipamento->patrimonio) }}" placeholder="008.048742">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="vencimento">Vencimento</label>
                    <input type="date" class="form-control" id="vencimento" name="vencimento" value="{{ old('vencimento', $equipamento->vencimento?->format('Y-m-d')) }}">
                    <small class="text-muted">Em branco: daqui a 10 anos.</small>
                </div>

                <div class="col-md-12">
                    <label class="form-label" for="local">Local</label>
                    <input type="text" class="form-control" id="local" name="local" value="{{ old('local', $equipamento->local) }}" placeholder="Sala 10">
                </div>

                <div class="col-md-7">
                    <label class="form-label" for="rede_id">Rede *</label>
                    <select class="form-select" id="rede_id" name="rede_id" required>
                        <option value="">Escolha uma rede</option>
                        @foreach($redes->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE) as $rede)
                            <option value="{{ $rede->id }}" @selected(old('rede_id', $equipamento->rede_id) == $rede->id)>{{ $rede->rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="ip">IP</label>
                    <input type="text" class="form-control" id="ip" name="ip" value="{{ old('ip', $equipamento->ip) }}" placeholder="automático">
                    <small class="text-muted">Em branco: o próximo IP livre da rede.</small>
                </div>

                <div class="col-md-12">
                    <label class="form-label" for="descricao">Descrição</label>
                    <textarea class="form-control" id="descricao" name="descricao" rows="5">{{ old('descricao', $equipamento->descricao) }}</textarea>
                </div>
            </div>

            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Salvar</button>
                <a href="{{ $editando ? route('equipamentos.show', $equipamento) : route('equipamentos.index') }}" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
