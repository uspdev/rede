{{-- Folha de patch cords de um rack (ligar as portas do patch panel no switch; sem sala).
     Variáveis: $rack, $patchPanels, $switches, $conexoesPP, $conexoesSW, $vinculos --}}
@php
    $cor = fn ($c) => $c ?: 'transparent';
    $tipoSw = function ($switch, $porta) {
        return $switch?->portasSwitch->firstWhere('porta', $porta)?->tipo;
    };
@endphp
<div class="folha">
    <div class="rel-cabecalho">
        <div>
            <div class="tipo">Relatório de patch cords</div>
            <h1>Rack {{ $rack->nome }}</h1>
            <div class="local">{{ collect([$rack->telecomRoom?->nome, $rack->predio?->nome])->filter()->implode(' · ') }}</div>
        </div>
        <div class="meta">Gerado em {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <div class="rel-resumo">
        <div><strong>{{ $patchPanels->count() }}</strong><span>patch panels</span></div>
        <div><strong>{{ $switches->count() }}</strong><span>switches</span></div>
        <div><strong>{{ $conexoesSW->count() }}</strong><span>patch cords</span></div>
    </div>

    {{-- ================= PATCH PANELS (ficam acima dos switches no rack) ================= --}}
    @foreach($patchPanels as $pp)
        <h2>Patch panel {{ $pp->nome }} <small>· {{ $pp->rotuloIntervalo() }} · {{ $pp->qtde_portas }} portas</small></h2>
        <table>
            <colgroup>
                <col style="width: 22mm"><col style="width: 32mm"><col style="width: 34mm">
                <col style="width: 38mm"><col style="width: 8mm"><col>
            </colgroup>
            <thead>
                <tr>
                    <th>Porta</th><th>Tipo de porta (patch panel)</th>
                    <th>Switch · porta</th><th>Tipo da porta (switch)</th><th class="num">OK</th><th>Observações</th>
                </tr>
            </thead>
            <tbody>
                @for($n = 1; $n <= $pp->qtde_portas; $n++)
                    @php
                        $v = $vinculos->get($pp->id . ':' . $n);
                        $c = $conexoesPP->get($pp->id . ':' . $n);
                        $tSw = $c ? $tipoSw($c->networkSwitch, $c->porta_switch) : null;
                    @endphp
                    <tr class="{{ !$v && !$c ? 'livre' : '' }}">
                        <td><strong>{{ $pp->rotuloPorta($n) }}</strong></td>
                        <td>
                            @if($v?->tipoPorta)<span class="sw" style="background: {{ $cor($v->tipoPorta->cor) }};"></span>{{ $v->tipoPorta->nome }}@else<span class="vazio">—</span>@endif
                        </td>
                        <td>
                            @if($c){{ $c->networkSwitch?->hostname }} · <strong>{{ $c->porta_switch }}</strong>@else<span class="vazio">não ligada</span>@endif
                        </td>
                        <td>
                            @if($tSw)<span class="sw" style="background: {{ $cor($tSw->cor) }};"></span>{{ $tSw->nome }}@if($tSw->vlan_resumo) <small>({{ $tSw->vlan_resumo }})</small>@endif @else<span class="vazio">—</span>@endif
                        </td>
                        <td class="ok"><i></i></td>
                        <td class="obs"></td>
                    </tr>
                @endfor
            </tbody>
        </table>
    @endforeach

    {{-- ================= SWITCHES ================= --}}
    @foreach($switches as $sw)
        @php $total = (int) ($sw->modeloSwitch?->qtde_portas ?: 24); @endphp
        <h2>
            Switch {{ $sw->hostname }}
            <small>· {{ $sw->ip ?: 'sem IP' }} · {{ trim(($sw->modeloSwitch?->fabricante ?? '') . ' ' . ($sw->modeloSwitch?->nome ?? '')) ?: 'sem modelo' }} · {{ $total }} portas</small>
        </h2>
        <table>
            <colgroup>
                <col style="width: 9mm"><col style="width: 40mm"><col style="width: 34mm">
                <col style="width: 34mm"><col style="width: 8mm"><col>
            </colgroup>
            <thead>
                <tr>
                    <th class="num">Nº</th><th>Tipo da porta (switch)</th><th>Porta do patch panel</th>
                    <th>Tipo de porta (patch panel)</th><th class="num">OK</th><th>Observações</th>
                </tr>
            </thead>
            <tbody>
                @for($n = 1; $n <= $total; $n++)
                    @php
                        $t = $tipoSw($sw, $n);
                        $c = $conexoesSW->get($sw->id . ':' . $n);
                        $v = $c ? $vinculos->get($c->patch_panel_id . ':' . $c->porta_patch_panel) : null;
                    @endphp
                    <tr class="{{ !$t && !$c ? 'livre' : '' }}">
                        <td class="num">{{ $n }}</td>
                        <td>
                            @if($t)<span class="sw" style="background: {{ $cor($t->cor) }};"></span>{{ $t->nome }}@if($t->vlan_resumo) <small>({{ $t->vlan_resumo }})</small>@endif @else<span class="vazio">—</span>@endif
                        </td>
                        <td>
                            @if($c)<strong>{{ $c->rotuloPortaPP() }}</strong>@else<span class="vazio">não ligada</span>@endif
                        </td>
                        <td>
                            @if($v?->tipoPorta)<span class="sw" style="background: {{ $cor($v->tipoPorta->cor) }};"></span>{{ $v->tipoPorta->nome }}@else<span class="vazio">—</span>@endif
                        </td>
                        <td class="ok"><i></i></td>
                        <td class="obs"></td>
                    </tr>
                @endfor
            </tbody>
        </table>
    @endforeach

    @if($patchPanels->isEmpty() && $switches->isEmpty())
        <p class="vazio">Este rack não tem patch panels nem switches cadastrados.</p>
    @endif

</div>
