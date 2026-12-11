@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-tags"></i> Tipos de Equipamento</h1>
            <a href="{{ route('tipos-equipamento.create') }}" class="btn btn-success"><i class="fas fa-plus"></i> Novo Tipo</a>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">
            Classificação dos equipamentos (ex.: Impressora, Câmera, Desktop). Cada equipamento tem um tipo só.
        </p>
        @if($tipos->isEmpty())
            <div class="alert alert-info">Nenhum tipo de equipamento cadastrado.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>Mapear tipo de porta no patch panel</th>
                            <th>Equipamentos</th>
                            <th width="150px">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tipos as $tipo)
                        <tr>
                            <td>@include('tipos-equipamento.badge', ['tipo' => $tipo])</td>
                            <td class="small">{{ $tipo->descricao ?: '—' }}</td>
                            <td class="small">
                                @if($tipo->tipoPorta)
                                    <span style="display:inline-block;width:0;height:0;border-left:5px solid transparent;border-right:5px solid transparent;border-bottom:9px solid {{ $tipo->tipoPorta->cor ?: '#ef4444' }};"></span>
                                    {{ $tipo->tipoPorta->nome }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($tipo->equipamentos_count)
                                    <a href="{{ route('equipamentos.index', ['tipo_equipamento_id' => $tipo->id]) }}">{{ $tipo->equipamentos_count }}</a>
                                @else
                                    0
                                @endif
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="{{ route('tipos-equipamento.edit', $tipo) }}" class="btn btn-warning btn-sm">Editar</a>
                                    <form action="{{ route('tipos-equipamento.destroy', $tipo) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza que deseja excluir este tipo de equipamento?')">Excluir</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
