@php
    $equipamentosDesenho = $rack->equipamentos()->with('modeloSwitch', 'portasSwitch.tipo')->withCount('conexoes')->get();

    /**
     * Calcula a posição (linha/coluna) de cada porta no painel frontal.
     * Blocos de até 48 portas, cada bloco com 2 linhas; colunas agrupadas de 6 em 6.
     *  - vertical:   1/2, 3/4, 5/6... (ímpares em cima)
     *  - horizontal: 1..metade em cima, o restante embaixo
     */
    $layoutPortas = function (int $total, string $numeracao) {
        $blocos = [];
        foreach (array_chunk(range(1, max($total, 1)), 48) as $bloco) {
            $cols = (int) ceil(count($bloco) / 2);
            $grupos = [];
            foreach ($bloco as $k => $porta) {
                if ($numeracao === 'vertical') {
                    $linha = $k % 2;
                    $col = intdiv($k, 2);
                } else {
                    $linha = intdiv($k, $cols);
                    $col = $k % $cols;
                }
                $grupos[intdiv($col, 6)][] = [
                    'porta' => $porta,
                    'linha' => $linha + 1,
                    'col' => $col % 6 + 1,
                ];
            }
            ksort($grupos);
            $blocos[] = $grupos;
        }
        return $blocos;
    };
@endphp

@once
<style>
    .sw-chassis {
        display: flex;
        align-items: stretch;
        background: linear-gradient(180deg, #4b5560 0%, #2f363d 40%, #262b31 100%);
        border: 1px solid #14171a;
        border-radius: 3px;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.15), 0 2px 4px rgba(0,0,0,.25);
    }
    .sw-ear {
        width: 18px;
        flex: 0 0 18px;
        background: linear-gradient(180deg, #6a737c, #444b52);
        display: flex;
        flex-direction: column;
        justify-content: space-around;
        align-items: center;
    }
    .sw-ear:first-child { border-right: 1px solid #14171a; border-radius: 3px 0 0 3px; }
    .sw-ear:last-child  { border-left: 1px solid #14171a;  border-radius: 0 3px 3px 0; margin-left: auto; }
    .sw-ear span {
        width: 7px; height: 7px; border-radius: 50%;
        background: radial-gradient(circle at 35% 35%, #d5dade, #6c737a);
        box-shadow: inset 0 0 1px #000;
    }

    .sw-brand {
        flex: 0 0 auto; max-width: 140px;
        padding: 9px 10px;
        border-left: 1px solid rgba(0,0,0,.4);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        color: #dfe4e8;
    }
    .sw-ip { font: 500 10px/1.3 system-ui, sans-serif; color: #aab2b9; margin-top: 2px; }
    .sw-model { font: 700 10px/1.25 system-ui, sans-serif; letter-spacing: .02em; overflow-wrap: anywhere; }
    .sw-chassis .rk-etiqueta { align-self: center; margin: 0 8px 0 auto; }
    .sw-chassis .sw-ear:last-child { margin-left: 0; }

    .sw-poe { font: 700 7px/1 system-ui, sans-serif; color: #1b1e21; background: #ffc107; border-radius: 2px; padding: 1px 3px; align-self: flex-start; margin-top: 3px; display: inline-block; }
    .sw-leds { display: flex; gap: 6px; margin-top: 6px; }
    .sw-led { display: flex; flex-direction: column; align-items: center; gap: 1px; font: 600 6px/1 system-ui, sans-serif; color: #aab2b9; }
    .sw-led i { width: 5px; height: 5px; border-radius: 50%; background: #2ecc71; box-shadow: 0 0 4px #2ecc71; display: block; }

    /* portas centralizadas no espaço livre do chassi */
    .sw-body { padding: 14px 14px; display: flex; flex-direction: column; justify-content: center; gap: 14px; margin: 0 0 0 calc(var(--rk-inicio, 80px) - 18px); }
    .sw-block { display: flex; gap: 14px; }
    .sw-group { display: grid; grid-template-columns: repeat(6, 25px); grid-template-rows: auto auto; gap: 6px 3px; align-content: start; }

    .sw-port { display: flex; flex-direction: column; align-items: center; gap: 1px; }
    .sw-port.bottom { flex-direction: column-reverse; }
    .sw-num { font: 600 10px/1 system-ui, sans-serif; color: #cfd4d9; display: flex; align-items: center; gap: 2px; }
    .sw-num i { width: 4px; height: 4px; border-radius: 50%; background: #3d444b; display: inline-block; }
    .sw-jack {
        width: 100%;
        aspect-ratio: 1 / 0.85;
        border-radius: 2px;
        padding: 2px;
        background: linear-gradient(180deg, #b8bec4, #8a9198);
        box-shadow: inset 0 0 0 1px rgba(0,0,0,.45);
        transition: transform .1s, box-shadow .1s;
    }
    .sw-jack::before {
        /* abertura RJ45: trava em cima nas portas de cima, embaixo nas de baixo */
        content: "";
        display: block;
        width: 100%;
        height: 100%;
        background: #0b0c0d;
        clip-path: polygon(0 0, 100% 0, 100% 72%, 72% 72%, 72% 100%, 28% 100%, 28% 72%, 0 72%);
    }
    .sw-port.top .sw-jack::before { transform: rotate(180deg); }
    .sw-port:hover .sw-jack { transform: scale(1.15); }
    /* faixa com a cor do tipo da porta do switch (fica entre as duas linhas de portas) */
    .sw-tipo { display: block; width: 100%; height: 3px; border-radius: 1px; }
</style>
@endonce

@if(($parte ?? 'unidades') === 'unidades')
    @foreach($equipamentosDesenho as $equipamento)
        @php
            $modelo = $equipamento->modeloSwitch;
            $totalPortas = (int) ($modelo?->qtde_portas ?: 24);
            $blocos = $layoutPortas($totalPortas, $modelo?->numeracao_portas ?? 'horizontal');
            $tiposDasPortas = $equipamento->portasSwitch->keyBy('porta');
        @endphp
        <div class="rk-u rk-u-sw sw-unit" data-dev="{{ $equipamento->id }}">
                <div class="sw-chassis">
                    <div class="sw-ear"><span></span>@if(count($blocos) > 1)<span></span>@endif</div>
                    <div class="sw-body">
                        @foreach($blocos as $grupos)
                            <div class="sw-block">
                                @foreach($grupos as $grupo)
                                    <div class="sw-group">
                                        @foreach($grupo as $p)
                                            @php $tipoSw = $tiposDasPortas->get($p['porta'])?->tipo; @endphp
                                            <div class="sw-port net-port {{ $p['linha'] === 1 ? 'top' : 'bottom' }}"
                                                 style="grid-row: {{ $p['linha'] }}; grid-column: {{ $p['col'] }};"
                                                 data-kind="sw"
                                                 data-dev="{{ $equipamento->id }}"
                                                 data-porta="{{ $p['porta'] }}"
                                                 data-label="{{ $equipamento->hostname }}"
                                                 data-tip="{{ $equipamento->hostname }} · porta {{ $p['porta'] }}"
                                                 data-tipo-id="{{ $tipoSw?->id }}"
                                                 data-tipo-cor="{{ $tipoSw?->cor }}"
                                                 data-tipo-nome="{{ $tipoSw ? $tipoSw->nome . ($tipoSw->vlan ? ' · VLAN ' . $tipoSw->vlan : '') : '' }}">
                                                <span class="sw-num"><i></i>{{ $p['porta'] }}</span>
                                                <span class="sw-jack"></span>
                                                <span class="sw-tipo" style="background: {{ $tipoSw?->cor ?: 'transparent' }};"></span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                    @can('admin')
                        <a class="rk-etiqueta" href="{{ route('equipamentos.show', ['equipamento' => $equipamento]) }}" title="Abrir o switch {{ $equipamento->hostname }}">{{ $equipamento->hostname }}</a>
                    @else
                        <span class="rk-etiqueta">{{ $equipamento->hostname }}</span>
                    @endcan
                    <div class="sw-brand">
                        <div>
                            <div class="sw-model">{{ $modelo?->fabricante }} {{ $modelo?->nome ?? 'Sem modelo' }}</div>
                            <div class="sw-ip">{{ $equipamento->ip ?: 'sem IP' }}</div>
                            <div class="sw-ip" title="Portas com patch cord para um patch panel">{{ $equipamento->conexoes_count }}/{{ $totalPortas }} portas conectadas</div>
                            @if($modelo?->poe)
                                <span class="sw-poe">PoE</span>
                            @endif
                            <button type="button" class="btn btn-sm sw-ver-cabos ver-cabos rk-btn-cabos d-block mt-1" data-dev="{{ $equipamento->id }}"
                                    title="Mostrar os patch cords deste switch até os patch panels">
                                <i class="fas fa-project-diagram"></i> <span class="rot-mostrar">Patch cords</span><span class="rot-ocultar">Ocultar</span>
                            </button>
                        </div>
                        <div class="sw-leds">
                            <span class="sw-led"><i></i>PWR</span>
                            <span class="sw-led"><i></i>SYS</span>
                        </div>
                    </div>
                    <div class="sw-ear"><span></span>@if(count($blocos) > 1)<span></span>@endif</div>
                </div>
        </div>
    @endforeach
@else
    @if($equipamentosDesenho->isNotEmpty())
    <div class="net-legend" style="margin-top: 0;">
        <strong class="small">Switches — tipo de porta:</strong>
        <span class="net-legend-item">
            <span class="net-legend-led" style="background: #2ecc71;"></span>Conectada a um patch panel
        </span>
        <span class="net-legend-item">
            <span class="sw-poe" style="margin: 0;">PoE</span>Modelo com PoE
        </span>
        @foreach($equipamentosDesenho->flatMap->portasSwitch->pluck('tipo')->filter()->unique('id')->sortBy('nome') as $t)
            <span class="net-legend-item">
                <span class="net-swatch" style="background: {{ $t->cor ?: 'transparent' }}; height: 6px;"></span>{{ $t->nome }}@if($t->vlan) (VLAN {{ $t->vlan }})@endif
            </span>
        @endforeach
    </div>
    @endif
@endif
