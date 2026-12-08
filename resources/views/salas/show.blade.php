@extends('main')

@section('content')

<br>

<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="h4 mb-0 text-dark">
                <i class="fas fa-door-open"></i> Local: {{ $sala->nome }}
                <small class="text-muted d-block">{{ $sala->predio->nome }}</small>
            </h1>
            <a href="{{ route('predios.salas', ['predio' => $sala->predio]) }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Portas Vinculadas Nesta Sala/Ambiente</h3>
        </div>

        @if($patchPanels->isEmpty())
            <div class="alert alert-info">Nenhuma porta vinculada a esta sala/ambiente.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Patch Panel</th>
                            <th>Rack</th>
                            <th>Prédio</th>
                            <th>Porta</th>
                            <th>Tipo de Porta</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($patchPanels as $pp)
                        @php
                            $tipoPorta = $pp->pivot->tipoPorta;
                        @endphp
                        <tr>
                            <td>{{ $pp->nome }}</td>
                            <td>{{ $pp->rack->nome }}</td>
                            <td>{{ $pp->rack->predio->nome }}</td>
                            <td><strong>{{ $pp->rotuloPorta((int) $pp->pivot->porta) }}</strong></td>
                            <td>
                                @if($tipoPorta)
                                    {{ $tipoPorta->nome }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end">
                                <form method="POST"
                                      action="{{ route('patch-panels.desvincular-sala', ['patchPanel' => $pp, 'sala' => $sala, 'porta' => $pp->pivot->porta]) }}"
                                      class="d-inline"
                                      onsubmit="return confirm('Desvincular a porta {{ $pp->rotuloPorta((int) $pp->pivot->porta) }} do patch panel {{ $pp->nome }} desta sala/ambiente? A marcação dela na planta, se houver, também será removida.');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="voltar" value="sala">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Desvincular porta">
                                        <i class="fas fa-unlink"></i> Desvincular
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center">
                {{ $patchPanels->links() }}
            </div>
        @endif
    </div>
</div>


@include('partials.auditoria', ['model' => $sala, 'filhos' => [[\App\Models\PatchPanelSala::class, 'sala_id']]])
@endsection
