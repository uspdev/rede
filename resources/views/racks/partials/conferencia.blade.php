{{-- Folha de conferência de um rack. Variáveis: $rack, $patchPanels, $switches, $conexoesPP, $conexoesSW, $vinculos --}}
@php
    $cor = fn ($c) => $c ?: 'transparent';
    $tipoSw = function ($switch, $porta) {
        return $switch?->portasSwitch->firstWhere('porta', $porta)?->tipo;
    };
@endphp
<div class="folha">
    <header>
        <div>
            <h1>Rack {{ $rack->nome }}</h1>
            <div class="sub">
                @if($rack->telecomRoom)Telecommunications Room: <strong>{{ $rack->telecomRoom->nome }}</strong> · @endif
                Prédio: <strong>{{ $rack->predio?->nome }}</strong>
            </div>
            <div class="sub">Gerado em {{ now()->format('d/m/Y H:i') }}</div>
        </div>
        <div class="campos">
            Conferido por: <span></span><br>
            Data: <span></span>
        </div>
    </header>

    <div class="resumo">
        <span><strong>{{ $patchPanels->count() }}</strong> patch panel(s)</span>
        <span><strong>{{ $switches->count() }}</strong> switch(es)</span>
        <span><strong>{{ $conexoesSW->count() }}</strong> patch cord(s) cadastrados</span>
    </div>
    <div class="legenda">
        <span><span class="sw" style="background:#fff;"></span> Conferido: marque se o que está no rack bate com o cadastro</span>
        <span>Anotações: o que precisa ser corrigido (no rack ou no sistema)</span>
    </div>

    {{-- ================= PATCH PANELS (ficam acima dos switches no rack) ================= --}}
    @foreach($patchPanels as $pp)
        <h2>Patch panel {{ $pp->nome }} <small>· {{ $pp->qtde_portas }} portas</small></h2>
        <table>
            <colgroup>
                <col style="width: 9mm"><col style="width: 30mm"><col style="width: 30mm">
                <col style="width: 28mm"><col style="width: 36mm"><col style="width: 8mm"><col>
            </colgroup>
            <thead>
                <tr>
                    <th>Nº</th><th>Sala/Ambiente</th><th>Tipo de porta (patch panel)</th>
                    <th>Switch · porta</th><th>Tipo da porta (switch)</th><th>OK</th><th>Anotações</th>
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
                        <td class="num">{{ $n }}</td>
                        <td>{!! $v?->sala ? e($v->sala->nome) : '<span class="vazio">—</span>' !!}</td>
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
                        <td class="anot"></td>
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
                <col style="width: 9mm"><col style="width: 36mm"><col style="width: 28mm">
                <col style="width: 30mm"><col style="width: 30mm"><col style="width: 8mm"><col>
            </colgroup>
            <thead>
                <tr>
                    <th>Nº</th><th>Tipo da porta (switch)</th><th>Patch panel · porta</th>
                    <th>Sala/Ambiente</th><th>Tipo de porta (patch panel)</th><th>OK</th><th>Anotações</th>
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
                            @if($c){{ $c->patchPanel?->nome }} · <strong>{{ $c->porta_patch_panel }}</strong>@if($c->patchPanel && $c->patchPanel->rack_id !== $rack->id) <small>(rack {{ $c->patchPanel->rack?->nome }})</small>@endif
                            @else<span class="vazio">não ligada</span>@endif
                        </td>
                        <td>{!! $v?->sala ? e($v->sala->nome) : '<span class="vazio">—</span>' !!}</td>
                        <td>
                            @if($v?->tipoPorta)<span class="sw" style="background: {{ $cor($v->tipoPorta->cor) }};"></span>{{ $v->tipoPorta->nome }}@else<span class="vazio">—</span>@endif
                        </td>
                        <td class="ok"><i></i></td>
                        <td class="anot"></td>
                    </tr>
                @endfor
            </tbody>
        </table>
    @endforeach

    @if($patchPanels->isEmpty() && $switches->isEmpty())
        <p class="vazio">Este rack não tem patch panels nem switches cadastrados.</p>
    @endif

    <div class="obs">
        <h2>Observações gerais</h2>
        @for($i = 0; $i < 6; $i++)<div class="linha"></div>@endfor
    </div>
</div>
