@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <span class="h4 mb-0 text-dark"><i class="fas fa-exchange-alt"></i> Migrar equipamentos entre redes</span>
    </div>
    <div class="card-body">
        <p class="text-muted small">Move <strong>todos</strong> os equipamentos da rede de origem para a de destino. Cada um recebe o próximo IP livre da rede de destino.</p>
        <form method="POST" action="{{ route('redes.migrar.store') }}" style="max-width: 700px;">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="from">Rede de origem</label>
                <select class="form-select" id="from" name="from" required>
                    <option value="">Selecione</option>
                    @foreach($redes as $rede)
                        <option value="{{ $rede->id }}" @selected(old('from') == $rede->id)>{{ $rede->rotulo }} ({{ $rede->equipamentos_count }} equipamento(s))</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label" for="to">Rede de destino</label>
                <select class="form-select" id="to" name="to" required>
                    <option value="">Selecione</option>
                    @foreach($redes as $rede)
                        <option value="{{ $rede->id }}" @selected(old('to') == $rede->id)>{{ $rede->rotulo }} ({{ $rede->disponiveis }} IP(s) livre(s))</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary" onclick="return confirm('Migrar todos os equipamentos da rede de origem?')">Migrar</button>
            <a href="{{ route('redes.index') }}" class="btn btn-secondary">Cancelar</a>
        </form>
    </div>
</div>
@endsection
