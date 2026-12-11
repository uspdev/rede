{{--
    Dados de UMA planta para a página de impressão (plantas.imprimir).
    Variáveis: $idx, $planta, $markers, $salas, $percursos, $viewBox, $publicUrl
    Opcionais: $urlImagem (imagem pública da planta), $tituloPlanta (título no lugar do nome da planta)
--}}
@php
    $tituloPlanta = $tituloPlanta ?? $planta->name;
    $corPadrao = '#ef4444'; // mesma cor usada nas outras telas para ponto sem tipo

    $config = [
        'idx' => $idx,
        'id' => $planta->id,
        'vb' => $viewBox,
        'escala' => (float) ($planta->escala_marcadores ?? 1),
        'recorte' => $planta->recorteValido(),
        'urlImagem' => $urlImagem ?? route('plantas.show', ['predio' => $planta->predio_id, 'planta' => $planta]),
        'titulo' => $tituloPlanta,
        'predio' => (optional($planta->predio)->nome ?? '—') . ($tituloPlanta !== $planta->name ? ' · Planta: ' . $planta->name : ''),
        'pontos' => $markers->map(fn ($m) => [
            'id' => $m->id,
            'x' => (float) $m->x,
            'y' => (float) $m->y,
            'nome' => $m->rotulo,
            'cor' => optional($m->tipoPorta)->cor ?: $corPadrao,
            'tipo' => (string) ($m->tipo_porta_id ?? 0),
            'fs' => (int) ($m->fontsize ?: 12),
            'pos' => $m->label_position ?: 'right',
            'dx' => (float) ($m->label_dx ?? 2.2),
            'dy' => (float) ($m->label_dy ?? -1.6),
        ])->values(),
        'salas' => $salas->map(fn ($s) => [
            'id' => $s->id,
            'x' => (float) $s->x,
            'y' => (float) $s->y,
            'nome' => $s->nome,
            'fs' => (int) ($s->fontsize ?: 12),
            'pos' => $s->label_position ?: 'right',
            'dx' => (float) ($s->label_dx ?? 2.2),
            'dy' => (float) ($s->label_dy ?? -1.6),
            'fora' => isset($salasDestaque) && !in_array($s->id, $salasDestaque),
        ])->values(),
        'tipos' => $markers->groupBy(fn ($m) => (string) ($m->tipo_porta_id ?? 0))
            ->map(fn ($grupo, $id) => [
                'id' => (string) $id,
                'nome' => optional($grupo->first()->tipoPorta)->nome ?? 'Não definido',
                'cor' => optional($grupo->first()->tipoPorta)->cor ?: $corPadrao,
                'qtde' => $grupo->count(),
            ])
            ->sortBy('nome')
            ->values(),
        'percursos' => $percursos->map->paraJs()->values(),
        'temPontos' => $markers->isNotEmpty(),
        'escalaM' => $planta->temEscala() ? $planta->escala_m_por_unidade : null,
    ];
@endphp

<script type="application/json" class="cfg-planta">@json($config)</script>

{{--
    Área invisível com os MESMOS marcadores da tela (mesmos partials/CSS).
    O JS mede onde o ícone realmente fica (nas marcações antigas o x/y era o centro
    do conjunto "ícone + nome"; nas novas já é o ícone) para posicioná-lo igual na impressão.
--}}
<div class="medicao" id="medicao-{{ $idx }}" aria-hidden="true" style="--escala-marcadores: {{ $planta->escala_marcadores ?? 1 }};">
    @include('plantas.partials.markers', ['markers' => $markers])
    @include('salas.partials.markers', ['salas' => $salas])
</div>

<template id="tpl-infra-{{ $idx }}">
    <div class="folha tabela">
        <div class="cabecalho">
            <div>
                <h1>{{ $tituloPlanta }} — Infraestrutura</h1>
                <div class="sub">Prédio: {{ optional($planta->predio)->nome ?? '—' }} · Planta: {{ $planta->name }} · eletrocalhas, canaletas e dutos</div>
            </div>
            <div class="dir">Gerado em {{ now()->format('d/m/Y H:i') }}</div>
        </div>
        <table>
            <thead>
                <tr><th style="width: 14mm;">Nº</th><th style="width: 40mm;">Tipo</th><th>Descrição / comentário</th>@if($planta->temEscala())<th class="num" style="width: 26mm;">Comprimento</th>@endif</tr>
            </thead>
            <tbody>
                @foreach($percursos as $i => $percurso)
                    @php $t = $percurso->estilo(); @endphp
                    <tr>
                        <td><span class="num-infra" style="background: {{ $t['cor'] }};">{{ $i + 1 }}</span></td>
                        <td>
                            <span class="linha-infra" style="border-top: {{ max(2, $t['largura']) }}px {{ $t['traco'] ? 'dashed' : 'solid' }} {{ $t['cor'] }};"></span>
                            {{ $t['nome'] }}
                        </td>
                        <td>{{ $percurso->descricao ?: '—' }}</td>
                        @if($planta->temEscala())
                            <td class="num">{{ number_format($planta->comprimentoMetros($percurso->pontos ?? []) ?? 0, 1, ',', '.') }} m</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="{{ $planta->temEscala() ? 4 : 3 }}">
                        Total: {{ $percursos->count() }} percurso(s)
                        @foreach($percursos->groupBy('tipo') as $tipo => $grupo)
                            · {{ \App\Models\PlantaPercurso::TIPOS[$tipo]['nome'] ?? $tipo }}: {{ $grupo->count() }}@if($planta->temEscala()) ({{ number_format($grupo->sum(fn ($p) => $planta->comprimentoMetros($p->pontos ?? []) ?? 0), 1, ',', '.') }} m)@endif
                        @endforeach
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</template>

<template id="tpl-tabela-{{ $idx }}">
    <div class="folha tabela">
        <div class="cabecalho">
            <div>
                <h1>{{ $tituloPlanta }} — Pontos</h1>
                <div class="sub">Prédio: {{ optional($planta->predio)->nome ?? '—' }} · Planta: {{ $planta->name }}</div>
            </div>
            <div class="dir">Gerado em {{ now()->format('d/m/Y H:i') }}</div>
        </div>
        <table>
            <thead>
                <tr><th>Ponto (Rack-Patch-Porta)</th><th>Tipo</th><th class="num">Comprimento</th><th>Comentário</th></tr>
            </thead>
            <tbody>
                @forelse($markers->groupBy(fn ($m) => optional($m->sala)->nome ?? 'Sem sala/ambiente definida') as $nomeSala => $pontosDaSala)
                    @php $salaObj = $pontosDaSala->first()?->sala; @endphp
                    <tr class="sala-row" data-sala>
                        <td colspan="4">{{ $nomeSala }}
                            @if($salaObj && $salaObj->descricao) <small>— {{ $salaObj->descricao }}</small>@endif
                        </td>
                    </tr>
                    @foreach($pontosDaSala as $ponto)
                        <tr data-tipo="{{ $ponto->tipo_porta_id ?? 0 }}" data-tamanho="{{ $ponto->tamanho ?? 0 }}">
                            <td><strong>{{ $ponto->rotulo }}</strong></td>
                            <td><span class="badge"><span class="tri" style="--cor: {{ optional($ponto->tipoPorta)->cor ?: $corPadrao }}"></span>{{ optional($ponto->tipoPorta)->nome ?? 'Não definido' }}</span></td>
                            <td class="num">{{ $ponto->tamanho ? number_format($ponto->tamanho, 2, ',', '.') . ' m' : '—' }}</td>
                            <td>{{ $ponto->comentario ?: '—' }}</td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="4">Nenhum ponto.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td>Total de pontos: <span class="totalPontos">{{ $markers->count() }}</span></td>
                    <td class="num">Cabeamento:</td>
                    <td class="num totalCabo">{{ number_format($markers->sum('tamanho'), 2, ',', '.') }} m</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
        <div class="rodape-link">Versão interativa: <a href="{{ $publicUrl }}">{{ $publicUrl }}</a></div>
    </div>
</template>
