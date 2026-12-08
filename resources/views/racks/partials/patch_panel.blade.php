@php
    // Cor usada quando a porta está vinculada mas não tem tipo definido
    $corPadraoVinculada = '#198754';

    $tiposPorta = \App\Models\TipoPorta::all()->keyBy('id');
    $patchPanelsDesenho = $rack->patchPanels()->with('salas.predio')->withCount('conexoes')->get();

    $legendaTipos = [];
    $temVinculoSemTipo = false;

    $paineis = $patchPanelsDesenho->map(function ($patchPanel) use ($tiposPorta, $corPadraoVinculada, &$legendaTipos, &$temVinculoSemTipo) {
        $portas = [];
        foreach ($patchPanel->salas as $sala) {
            $tipo = $tiposPorta->get($sala->pivot->tipo_porta_id);
            $cor = $tipo?->cor ?: $corPadraoVinculada;

            if ($tipo && $tipo->cor) {
                $legendaTipos[$tipo->id] = $tipo;
            } else {
                $temVinculoSemTipo = true;
            }

            $tip = $sala->nome;
            if ($sala->predio) {
                $tip .= ' (' . $sala->predio->nome . ')';
            }
            $tip .= ' · ' . ($tipo?->nome ?? 'Sem tipo');
            if ($sala->pivot->comentario) {
                $tip .= ' · ' . $sala->pivot->comentario;
            }

            $portas[$sala->pivot->porta] = [
                'cor' => $cor,
                'tip' => $tip,
                'sala_id' => $sala->id,
                'tipo_id' => $sala->pivot->tipo_porta_id,
                'tipo_nome' => $tipo?->nome,
                'comentario' => $sala->pivot->comentario,
                'tamanho' => $sala->pivot->tamanho,
                'marcada' => (bool) $sala->pivot->planta_id,
            ];
        }

        return ['model' => $patchPanel, 'portas' => $portas];
    });
@endphp

@once
<style>
    .pp-panel {
        position: relative;
        display: flex;
        align-items: stretch;
        background: linear-gradient(180deg, #3a3f45 0%, #24282c 45%, #1b1e21 100%);
        border: 1px solid #111;
        border-radius: 3px;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.12), 0 2px 4px rgba(0,0,0,.25);
    }
    .pp-ear {
        width: 18px;
        flex: 0 0 18px;
        background: linear-gradient(180deg, #5b6168, #3b4046);
        display: flex;
        flex-direction: column;
        justify-content: space-around;
        align-items: center;
    }
    .pp-ear:first-child { border-right: 1px solid #111; border-radius: 3px 0 0 3px; }
    .pp-ear:last-child  { border-left: 1px solid #111;  border-radius: 0 3px 3px 0; margin-left: auto; }
    .pp-ear span {
        width: 7px; height: 7px; border-radius: 50%;
        background: radial-gradient(circle at 35% 35%, #c9ced3, #6c737a);
        box-shadow: inset 0 0 1px #000;
    }

    /* portas centralizadas no painel; etiqueta branca de identificação no lado esquerdo */
    /* a primeira porta começa no mesmo ponto em todos os equipamentos (--rk-inicio, a partir da borda) */
    .pp-body { padding: 14px 14px; display: flex; flex-direction: column; gap: 12px; margin: 0 0 0 calc(var(--rk-inicio, 80px) - 18px); }
    .pp-panel .rk-etiqueta { align-self: center; margin: 0 10px; }
    .pp-panel .rk-info-in { margin-left: auto; }
    .pp-ear:last-child { margin-left: 0 !important; }
    /* posição sem conector (patch panel "descarregado"): tampa cega */
    .pp-vazio { display: flex; flex-direction: column; align-items: center; gap: 1px; }
    .pp-vazio .pp-num { visibility: hidden; }
    .pp-vazio .pp-tampa { width: 100%; aspect-ratio: 1 / 0.9; border-radius: 2px; background: linear-gradient(180deg, #2a2e32, #1f2226); box-shadow: inset 0 0 0 1px rgba(255,255,255,.06), inset 0 1px 2px rgba(0,0,0,.6); }

    .pp-row { display: flex; gap: 14px; }
    .pp-group { display: grid; grid-template-columns: repeat(6, 26px); gap: 4px; }

    .pp-port { display: flex; flex-direction: column; align-items: center; gap: 1px; }
    .pp-num { font: 600 10px/1 system-ui, sans-serif; color: #cfd4d9; display: flex; align-items: center; gap: 2px; }
    .pp-num i { width: 4px; height: 4px; border-radius: 50%; background: #3a3f44; display: inline-block; }
    .pp-jack {
        width: 100%;
        aspect-ratio: 1 / 0.9;
        border-radius: 2px;
        padding: 2px;
        background: #4a5057;
        box-shadow: inset 0 0 0 1px rgba(0,0,0,.5);
        transition: transform .1s, box-shadow .1s;
    }
    .pp-jack::before {
        /* abertura do conector RJ45 */
        content: "";
        display: block;
        width: 100%;
        height: 100%;
        background: #0b0c0d;
        clip-path: polygon(0 0, 100% 0, 100% 72%, 72% 72%, 72% 100%, 28% 100%, 28% 72%, 0 72%);
    }
    .pp-port.is-linked .pp-jack { background: var(--pp-cor); box-shadow: 0 0 4px var(--pp-cor), inset 0 0 0 1px rgba(0,0,0,.35); }

    /* Porta sem sala/ambiente: "?" para destacar que o destino não foi identificado */
    .pp-jack { position: relative; }
    .pp-port:not(.is-linked) .pp-jack::after,
    .pp-sem-sala {
        content: "?";
        font: 800 14px/1 system-ui, sans-serif;
        color: #ffc107;
        text-shadow: 0 0 2px #000, 0 0 3px #000;
    }
    .pp-port:not(.is-linked) .pp-jack::after {
        position: absolute; inset: 0;
        display: flex; align-items: center; justify-content: center;
        pointer-events: none;
    }
    .pp-sem-sala { display: inline-flex; align-items: center; justify-content: center; width: 14px; height: 14px; border-radius: 3px; background: #4a5057; border: 1px solid rgba(0,0,0,.35); }
    .pp-port:hover .pp-jack { transform: scale(1.15); }
</style>
@endonce

@if(($parte ?? 'unidades') === 'unidades')
    @foreach($paineis as $painel)
        @php
            $patchPanel = $painel['model'];
            $totalPortas = (int) $patchPanel->qtde_portas;
            $linhas = array_chunk(range(1, max($totalPortas, 1)), 24);
        @endphp
        <div class="rk-u rk-u-pp" data-pp="{{ $patchPanel->id }}">
            <div class="pp-panel">
                <div class="pp-ear"><span></span>@if(count($linhas) > 1)<span></span>@endif</div>
                <div class="pp-body">
                    @foreach($linhas as $linha)
                        @php
                            // sempre 24 posições por linha, alinhadas com os outros painéis;
                            // linha incompleta começa pela esquerda (tampas cegas à direita)
                            $posicoes = array_merge($linha, array_fill(0, 24 - count($linha), null));
                        @endphp
                        <div class="pp-row">
                            @foreach(array_chunk($posicoes, 6) as $grupo)
                                <div class="pp-group">
                                    @foreach($grupo as $porta)
                                        @if($porta === null)
                                            <div class="pp-vazio" title="Posição sem conector"><span class="pp-num"><i></i>0</span><span class="pp-tampa"></span></div>
                                            @continue
                                        @endif
                                        @php $info = $painel['portas'][$porta] ?? null; @endphp
                                        <div class="pp-port net-port {{ $info ? 'is-linked' : '' }}"
                                             @if($info) style="--pp-cor: {{ $info['cor'] }};" @endif
                                             data-kind="pp"
                                             data-dev="{{ $patchPanel->id }}"
                                             data-porta="{{ $porta }}"
                                             data-label="{{ $patchPanel->nome }}"
                                             data-rotulo="{{ $patchPanel->rotuloPorta($porta) }}"
                                             @if($info)
                                             data-sala-id="{{ $info['sala_id'] }}"
                                             data-tipo-id="{{ $info['tipo_id'] }}"
                                             data-tipo-nome="{{ $info['tipo_nome'] ?? '' }}"
                                             data-comentario="{{ $info['comentario'] }}"
                                             data-tamanho="{{ $info['tamanho'] }}"
                                             data-marcada="{{ $info['marcada'] ? 1 : 0 }}"
                                             @endif
                                             data-tip="{{ $patchPanel->rotuloPorta($porta) }} · {{ $info['tip'] ?? 'sem sala/ambiente' }}">
                                            <span class="pp-num"><i></i>{{ $porta }}</span>
                                            <span class="pp-jack"></span>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                {{-- informações no espaço livre à direita das portas --}}
                <div class="rk-info-in">
                    <span title="Portas vinculadas a uma sala/ambiente">{{ count($painel['portas']) }}/{{ $totalPortas }} portas vinculadas</span>
                    <span title="Portas com patch cord conectado a um switch">{{ $patchPanel->conexoes_count }}/{{ $totalPortas }} portas conectadas</span>
                    <button type="button" class="btn btn-sm pp-ver-cabos ver-cabos rk-btn-cabos" data-pp="{{ $patchPanel->id }}"
                            title="Mostrar os patch cords deste patch panel até os switches">
                        <i class="fas fa-project-diagram"></i> <span class="rot-mostrar">Patch cords</span><span class="rot-ocultar">Ocultar</span>
                    </button>
                </div>
                <a class="rk-etiqueta" href="{{ route('patch-panels.show', ['patchPanel' => $patchPanel]) }}" title="Abrir o patch panel {{ $patchPanel->nome }} ({{ $patchPanel->rotuloIntervalo() }})">{{ $patchPanel->nome }}</a>
                <div class="pp-ear"><span></span>@if(count($linhas) > 1)<span></span>@endif</div>
            </div>
        </div>
    @endforeach
@else
    @if($paineis->isNotEmpty())
    <div class="net-legend" style="margin-top: 0;">
        <strong class="small">Patch panels — tipo de porta:</strong>
        @foreach($legendaTipos as $tipo)
            <span class="net-legend-item">
                <span class="net-swatch" style="background: {{ $tipo->cor }};"></span>{{ $tipo->nome }}
            </span>
        @endforeach
        @if($temVinculoSemTipo || empty($legendaTipos))
            <span class="net-legend-item">
                <span class="net-swatch" style="background: {{ $corPadraoVinculada }};"></span>Vinculada a sala (sem tipo)
            </span>
        @endif
        <span class="net-legend-item">
            <span class="pp-sem-sala">?</span>Sem sala/ambiente
        </span>
        <span class="net-legend-item">
            <span class="net-legend-led" style="background: #2ecc71;"></span>Conectada a um switch (patch cord)
        </span>
    </div>
    @endif
@endif
