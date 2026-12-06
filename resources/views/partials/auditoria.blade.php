{{-- Histórico de alterações (owen-it/laravel-auditing). Uso: @include('partials.auditoria', ['model' => $x]) --}}
@php $eventos = ['created' => 'criou', 'updated' => 'alterou', 'deleted' => 'excluiu', 'restored' => 'restaurou']; @endphp
<div class="card mt-3">
    <div class="card-header"><strong><i class="fas fa-history"></i> Histórico</strong></div>
    <div class="card-body p-0">
        @if($model->audits->isEmpty())
            <p class="text-muted small m-3">Sem alterações registradas.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr><th style="width: 140px;">Data</th><th style="width: 220px;">Quem</th><th>Mudanças</th></tr>
                    </thead>
                    <tbody>
                        @foreach($model->audits->sortByDesc('id') as $audit)
                            <tr>
                                <td class="small text-nowrap">{{ $audit->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="small">{{ $audit->user?->name ?? 'sistema' }} <span class="text-muted">{{ $eventos[$audit->event] ?? $audit->event }}</span></td>
                                <td class="small">
                                    @php
                                        $antes = (array) ($audit->old_values ?? []);
                                        $depois = (array) ($audit->new_values ?? []);
                                        $mostrar = fn ($v) => is_scalar($v) || is_null($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
                                    @endphp
                                    @foreach(array_unique(array_merge(array_keys($antes), array_keys($depois))) as $campo)
                                        <strong>{{ $campo }}:</strong>
                                        @if(array_key_exists($campo, $antes)){{ $mostrar($antes[$campo]) }} <strong>&rarr;</strong>@endif
                                        {{ $mostrar($depois[$campo] ?? null) }}<br>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
