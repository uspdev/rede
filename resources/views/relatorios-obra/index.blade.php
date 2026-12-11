@extends('main')

@section('content')
<div class="d-flex justify-content-between align-items-center mt-3 mb-2">
    <h4 class="mb-0"><i class="fas fa-hard-hat"></i> Relatórios de obra @if($predio)<small class="text-muted">· {{ $predio->nome }}</small>@endif</h4>
    <div>
        @if($predio)
            <a href="{{ route('plantas.index', ['predio' => $predio]) }}" class="btn btn-outline-secondary"><i class="fas fa-map"></i> Plantas</a>
            <a href="{{ route('predios.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Prédios</a>
        @endif
        <a href="{{ route('relatorios-obra.create', $predio ? ['predio' => $predio->id] : []) }}" class="btn btn-success"><i class="fas fa-plus"></i> Novo relatório</a>
    </div>
</div>
<p class="text-muted small">
    Um relatório de obra mostra só parte de uma planta (as salas, os pontos e as eletrocalhas/canaletas/dutos escolhidos),
    para a empresa que vai fazer uma reforma. <strong>Ativo</strong>, ele aparece na página inicial e abre sem login,
    na versão interativa e na de impressão/PDF. <strong>Desativado</strong>, some da página inicial e só administradores conseguem abrir.
</p>

<div class="table-responsive">
<table class="table table-sm table-hover align-middle">
    <thead class="thead-light">
        <tr><th>Título</th><th>Prédio · planta</th><th>Empresa</th><th class="text-center">Salas</th><th class="text-center">Pontos</th><th class="text-center">Infra</th><th>Atualizado</th><th>Situação</th><th class="text-right">Ações</th></tr>
    </thead>
    <tbody>
        @forelse($relatorios as $r)
            <tr class="{{ $r->ativo ? '' : 'text-muted' }}">
                <td><a href="{{ route('relatorios-obra.edit', $r) }}"><strong>{{ $r->titulo }}</strong></a></td>
                <td>{{ $r->planta?->predio?->nome }} · {{ $r->planta?->name }}</td>
                <td>{{ $r->empresa ?: '—' }}</td>
                <td class="text-center">{{ $r->salas_count }}</td>
                <td class="text-center">{{ $r->pontos_count }}</td>
                <td class="text-center">{{ $r->percursos_count }}</td>
                <td class="small">{{ $r->updated_at?->format('d/m/Y H:i') }}@if($r->user)<br>{{ $r->user->name }}@endif</td>
                <td>
                    <form method="POST" action="{{ route('relatorios-obra.ativo', $r) }}" class="d-inline">
                        @csrf @method('PATCH')
                        <input type="hidden" name="ativo" value="{{ $r->ativo ? 0 : 1 }}">
                        @if($r->ativo)
                            <button class="btn btn-sm btn-success" title="Clique para desativar (deixa de ser público)"><i class="fas fa-globe"></i> Ativo (público)</button>
                        @else
                            <button class="btn btn-sm btn-outline-secondary" title="Clique para ativar (aparece na página inicial)"><i class="fas fa-eye-slash"></i> Desativado</button>
                        @endif
                    </form>
                </td>
                <td class="text-right text-nowrap">
                    <a href="{{ route('obras.show', $r) }}" class="btn btn-sm btn-outline-primary" title="Ver a página"><i class="fas fa-eye"></i></a>
                    <a href="{{ route('obras.imprimir', $r) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Imprimir / PDF"><i class="fas fa-print"></i></a>
                    <a href="{{ route('relatorios-obra.edit', $r) }}" class="btn btn-sm btn-outline-secondary" title="Editar"><i class="fas fa-pen"></i></a>
                    <form method="POST" action="{{ route('relatorios-obra.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Excluir o relatório de obra &quot;{{ $r->titulo }}&quot;? A planta, as salas e os pontos não são alterados.');">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" title="Excluir"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">Nenhum relatório de obra ainda. <a href="{{ route('relatorios-obra.create', $predio ? ['predio' => $predio->id] : []) }}">Criar o primeiro</a>.</td></tr>
        @endforelse
    </tbody>
</table>
</div>
@endsection
