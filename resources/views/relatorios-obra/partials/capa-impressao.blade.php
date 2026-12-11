{{--
    Folha de rosto do relatório de obra na impressão (plantas.imprimir com $relatorio).
    Variáveis: $relatorio, $item (dados de PlantaController::dadosImpressao)
--}}
@php
    $planta = $item['planta'];
    $markers = $item['markers'];
    $percursos = $item['percursos'];
    $salasSel = $relatorio->salas->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE);
@endphp
<template id="tpl-capa">
    <div class="folha tabela">
        <div class="cabecalho">
            <div>
                <h1>{{ $relatorio->titulo }}</h1>
                <div class="sub">Relatório de obra · Prédio: {{ $planta->predio?->nome ?? '—' }} · Planta: {{ $planta->name }}</div>
            </div>
            <div class="dir">Gerado em {{ now()->format('d/m/Y H:i') }}</div>
        </div>

        <table style="margin-top: 2mm;">
            <tbody>
                @if($relatorio->empresa)
                    <tr><th style="width: 45mm;">Empresa / responsável</th><td>{{ $relatorio->empresa }}</td></tr>
                @endif
                <tr><th style="width: 45mm;">Prédio</th><td>{{ $planta->predio?->nome ?? '—' }}</td></tr>
                <tr><th>Planta</th><td>{{ $planta->name }}</td></tr>
                @if($planta->temEscala())
                    @php [$lm, $am] = $planta->dimensoesMetros(); @endphp
                    <tr><th>Escala da planta</th><td>definida — a planta inteira mede ≈ {{ number_format($lm, 1, ',', '.') }} × {{ number_format($am, 1, ',', '.') }} m; cada folha traz a barra de escala</td></tr>
                @endif
                <tr><th>Atualizado em</th><td>{{ $relatorio->updated_at?->format('d/m/Y H:i') }}</td></tr>
            </tbody>
        </table>

        @if($relatorio->descricao)
            <h2 class="titulo-secao">Descrição</h2>
            <div style="font-size: 9.5pt; line-height: 1.45; white-space: pre-line;">{{ $relatorio->descricao }}</div>
        @endif

        <h2 class="titulo-secao">Resumo</h2>
        <table>
            <thead><tr><th>Item</th><th class="num" style="width: 30mm;">Quantidade</th><th>Detalhe</th></tr></thead>
            <tbody>
                <tr>
                    <td>Salas / ambientes</td>
                    <td class="num">{{ $salasSel->count() }}</td>
                    <td>{{ $salasSel->pluck('nome')->implode(', ') ?: '—' }}</td>
                </tr>
                <tr>
                    <td>Pontos de rede</td>
                    <td class="num">{{ $markers->count() }}</td>
                    <td>
                        @foreach($markers->groupBy(fn ($m) => optional($m->tipoPorta)->nome ?? 'Não definido')->sortKeys() as $tipo => $g)
                            {{ $tipo }}: {{ $g->count() }}@if(!$loop->last) · @endif
                        @endforeach
                        @if($markers->sum('tamanho') > 0) · cabeamento: {{ number_format($markers->sum('tamanho'), 2, ',', '.') }} m @endif
                    </td>
                </tr>
                @foreach($percursos->groupBy('tipo') as $tipo => $g)
                    <tr>
                        <td>{{ \App\Models\PlantaPercurso::TIPOS[$tipo]['nome'] ?? $tipo }}</td>
                        <td class="num">{{ $g->count() }}</td>
                        <td>@if($planta->temEscala())comprimento ≈ {{ number_format($g->sum(fn ($p) => $planta->comprimentoMetros($p->pontos ?? []) ?? 0), 1, ',', '.') }} m @else — @endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="rodape-link" style="margin-top: 4mm;">Versão online (sempre atualizada): <a href="{{ route('obras.show', $relatorio) }}">{{ route('obras.show', $relatorio) }}</a></div>
    </div>
</template>
