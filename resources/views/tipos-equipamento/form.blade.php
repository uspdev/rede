@extends('main')

@section('content')
@php $editando = $tipo->exists; @endphp
<div class="card">
    <div class="card-header">
        <h1>{{ $editando ? 'Editar Tipo de Equipamento: ' . $tipo->nome : 'Cadastrar Novo Tipo de Equipamento' }}</h1>
    </div>
    <div class="card-body">
        <form action="{{ $editando ? route('tipos-equipamento.update', $tipo) : route('tipos-equipamento.store') }}" method="POST">
            @csrf
            @if($editando) @method('PUT') @endif

            <div class="mb-3">
                <label for="nome" class="form-label">Nome *</label>
                <input type="text" class="form-control @error('nome') is-invalid @enderror" id="nome" name="nome"
                       value="{{ old('nome', $tipo->nome) }}" placeholder="Ex.: Impressora, Câmera, Desktop" required>
                @error('nome')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="descricao" class="form-label">Descrição</label>
                <textarea class="form-control" id="descricao" name="descricao" rows="3">{{ old('descricao', $tipo->descricao) }}</textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Cor</label>
                @include('partials.cor-picker', ['name' => 'cor', 'valor' => old('cor', $tipo->cor ?? '#6C757D'), 'ajuda' => 'Cor da etiqueta do tipo nas listas de equipamentos.'])
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('tipos-equipamento.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn {{ $editando ? 'btn-primary' : 'btn-success' }}">{{ $editando ? 'Atualizar' : 'Salvar' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
