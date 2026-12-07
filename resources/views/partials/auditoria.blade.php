{{--
    Histórico de alterações de um registro. Uso: @include('partials.auditoria', ['model' => $x])
    'filhos' (opcional): registros ligados cujo histórico entra junto, mesmo os já excluídos,
    como [[PortaSwitch::class, 'network_switch_id'], ...] (a coluna aponta para $model).
--}}
@php
    $limite = 50;
    $filhos = $filhos ?? [];
    $auditsModel = \OwenIt\Auditing\Models\Audit::query()->with('user', 'auditable')
        ->where(function ($q) use ($model, $filhos) {
            $q->where(fn ($q) => $q->where('auditable_type', $model->getMorphClass())->where('auditable_id', $model->getKey()));
            foreach ($filhos as [$classe, $coluna]) {
                // a coluna pode estar nos valores antigos (exclusão) ou novos (criação/alteração)
                $q->orWhere(fn ($q) => $q->where('auditable_type', (new $classe)->getMorphClass())
                    ->where(fn ($q) => $q->whereRaw("JSON_VALUE(old_values, '$.{$coluna}') = ?", [$model->getKey()])
                        ->orWhereRaw("JSON_VALUE(new_values, '$.{$coluna}') = ?", [$model->getKey()])));
            }
        })
        ->latest('id')->limit($limite + 1)->get();
    $temMais = $auditsModel->count() > $limite;
    $auditsModel = $auditsModel->take($limite);
    \App\Support\Auditoria::preparar($auditsModel);
@endphp
@include('partials.auditoria-estilos')
<div class="card mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-history"></i> Histórico</strong>
        @can('admin')
            <a href="{{ route('log.index', ['tipo' => $model->getMorphClass(), 'registro' => $model->getKey()]) }}" class="small">ver no log <i class="fas fa-external-link-alt"></i></a>
        @endcan
    </div>
    <div class="card-body">
        @if($auditsModel->isEmpty())
            <p class="text-muted small mb-0">Sem alterações registradas.</p>
        @else
            <div class="aud-lista">
                @foreach($auditsModel as $audit)
                    @include('partials.auditoria-item', ['audit' => $audit, 'mostrarRegistro' => $audit->auditable_type !== $model->getMorphClass() || $audit->auditable_id != $model->getKey()])
                @endforeach
            </div>
            @if($temMais)
                <p class="small text-muted mb-0">Mostrando as {{ $limite }} alterações mais recentes. <a href="{{ route('log.index', ['tipo' => $model->getMorphClass(), 'registro' => $model->getKey()]) }}">Ver todas no log</a>.</p>
            @endif
        @endif
    </div>
</div>
