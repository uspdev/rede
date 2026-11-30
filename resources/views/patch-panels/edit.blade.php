@extends('main')

@section('content')
<div class="card">
    <div class="card-header">
        <h1>Editar Patch Panel: {{ $patchPanel->nome }}</h1>
    </div>
    <div class="card-body">
        <form action="{{ route('patch-panels.update', ['patchPanel' => $patchPanel]) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="mb-3">
                <label for="rack_id" class="form-label">Rack *</label>
                <select class="form-select" id="rack_id" name="rack_id" required>
                    @foreach($racks as $rack)
                        <option value="{{ $rack->id }}" {{ $patchPanel->rack_id == $rack->id ? 'selected' : '' }}>
                            {{ $rack->nome }} ({{ $rack->telecomRoom?->nome ? $rack->telecomRoom->nome . ' · ' : '' }}{{ $rack->predio->nome }})
                        </option>
                    @endforeach
                </select>
            </div>
            
            <div class="mb-3">
                <label for="nome" class="form-label">Identificação *</label>
                <input type="text" class="form-control" id="nome" name="nome" value="{{ $patchPanel->nome }}">
            </div>
            
            <div class="mb-3">
                <label for="qtde_portas" class="form-label">Quantidade de Portas *</label>
                <input type="number" class="form-control" id="qtde_portas" name="qtde_portas" min="{{ $emUso['porta'] ?? 1 }}" value="{{ old('qtde_portas', $patchPanel->qtde_portas) }}">
                @if($emUso)
                    <div class="form-text text-muted small">Mínimo: <strong>{{ $emUso['porta'] }}</strong> — a porta {{ $emUso['porta'] }} está {{ $emUso['motivo'] }}.</div>
                @endif
            </div>
            
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ url()->previous() }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-success">Atualizar</button>
            </div>
        </form>
    </div>
</div>
@endsection
