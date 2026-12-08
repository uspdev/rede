@extends('layouts.relatorio')

{{--
    Relatórios por sala, para percorrer o prédio sala a sala:
     - modo "pontos": patch panel · porta, tipo de porta e observações (achar os pontos);
     - modo "equipamentos": o mesmo, com o equipamento ligado em cada ponto.
    No fim, os pontos não identificados (portas de patch panel sem sala), com a sala em branco para anotar.
    Variáveis: $modo, $nomeRel, $cabecalho, $local, $porSala (sala => pontos), $semSala (patch panel => portas),
               $equipamentos ("pp:porta" => Equipamento), $mostrarRack
--}}

@php
    $comEquip = $modo === 'equipamentos';
    $totalPontos = $porSala->sum(fn ($l) => $l->count());
    $comEquipamento = $comEquip ? $porSala->flatten()->filter(fn ($v) => $equipamentos->has($v->patch_panel_id . ':' . $v->porta))->count() : 0;
    $cor = fn ($c) => $c ?: 'transparent';
    $totalSemSala = collect($semSala)->flatten(1)->sum(fn ($l) => $l->count());
    $semSalaConectadas = $semSala['conectadas']->sum(fn ($l) => $l->count());
@endphp

@section('controles')
    @if($totalSemSala)
        <label><input type="checkbox" id="opt-sem-sala" checked onchange="document.getElementById('nao-identificados').style.display = this.checked ? '' : 'none'"> Incluir pontos não identificados ({{ $totalSemSala }})</label>
    @endif
    @if($comEquip)
        <label><input type="checkbox" id="opt-livres" checked> Incluir pontos sem equipamento</label>
    @endif
@endsection

@section('folhas')
<div class="folha">
    <div class="rel-cabecalho">
        <div>
            <div class="tipo">{{ $nomeRel }}</div>
            <h1>{{ $cabecalho }}</h1>
            <div class="local">{{ $local }}</div>
        </div>
        <div class="meta">Gerado em {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <div class="rel-resumo">
        <div><strong>{{ $porSala->count() }}</strong><span>salas/ambientes</span></div>
        <div><strong>{{ $totalPontos }}</strong><span>pontos identificados</span></div>
        <div><strong>{{ $totalSemSala }}</strong><span>não identificados</span></div>
        <div><strong>{{ $semSalaConectadas }}</strong><span>não identificados conectados</span></div>
        @if($comEquip)
            <div><strong>{{ $comEquipamento }}</strong><span>com equipamento</span></div>
            <div><strong>{{ $totalPontos - $comEquipamento }}</strong><span>sem equipamento</span></div>
        @endif
    </div>

    @if($porSala->isEmpty())
        <p class="vazio">Nenhuma porta de patch panel vinculada a sala/ambiente.</p>
    @else
        <table>
            @if($comEquip)
                <colgroup>
                    <col style="width: 26mm"><col style="width: 30mm">
                    <col style="width: 30mm"><col style="width: 30mm"><col style="width: 22mm"><col style="width: 7mm"><col>
                </colgroup>
                <thead>
                    <tr>
                        <th>Porta</th><th>Tipo de porta</th>
                        <th>Equipamento</th><th>MAC</th><th>IP</th><th class="num">OK</th><th>Observações</th>
                    </tr>
                </thead>
            @else
                <colgroup>
                    <col style="width: 32mm"><col style="width: 44mm"><col style="width: 7mm"><col>
                </colgroup>
                <thead>
                    <tr>
                        <th>Porta</th><th>Tipo de porta (patch panel)</th>
                        <th class="num">OK</th><th>Observações</th>
                    </tr>
                </thead>
            @endif
            <tbody>
                @foreach($porSala as $sala => $pontos)
                    <tr class="grupo">
                        <td colspan="{{ $comEquip ? 7 : 4 }}">
                            {{ $sala }}
                            <small>· {{ $pontos->count() }} {{ $pontos->count() === 1 ? 'ponto' : 'pontos' }}</small>
                        </td>
                    </tr>
                    @foreach($pontos as $v)
                        @php $e = $comEquip ? $equipamentos->get($v->patch_panel_id . ':' . $v->porta) : null; @endphp
                        <tr class="{{ $comEquip && !$e ? 'livre' : '' }}">
                            <td>
                                <strong>{{ $v->rotulo }}</strong>
                            </td>
                            <td>
                                @if($v->tipoPorta)<span class="sw" style="background: {{ $cor($v->tipoPorta->cor) }};"></span>{{ $v->tipoPorta->nome }}@else<span class="vazio">—</span>@endif
                            </td>
                            @if($comEquip)
                                @if($e)
                                    <td><strong>{{ $e->patrimonio ?: '—' }}</strong>@if($e->tipos->isNotEmpty()) <small>{{ $e->tipos->pluck('nome')->join(', ') }}</small>@endif</td>
                                    <td style="font-family: monospace; font-size: 8pt;">{{ $e->macaddress }}</td>
                                    <td>{!! $e->ip ? e($e->ip) : '<span class="vazio">desativado</span>' !!}</td>
                                @else
                                    <td colspan="3"><span class="vazio">nenhum equipamento cadastrado neste ponto</span></td>
                                @endif
                            @endif
                            <td class="ok"><i></i></td>
                            <td class="obs">{{ $v->comentario }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
        <div class="rodape-nota">
            @if($comEquip)
                Pontos: portas do patch panel vinculadas à sala/ambiente. Equipamento: o cadastrado no sistema como ligado naquela porta do patch panel. Observações: comentário do ponto no cadastro, com espaço para anotar.
            @else
                Pontos: portas do patch panel vinculadas à sala/ambiente. Observações: comentário do ponto no cadastro, com espaço para anotar.
            @endif
        </div>
    @endif

    @if($totalSemSala)
        <section id="nao-identificados">
            <h2 style="margin-top: 18px;">Pontos não identificados <small>· {{ $totalSemSala }} portas de patch panel sem sala vinculada: anote a sala onde o ponto chega</small></h2>
            <p class="rodape-nota" style="margin: 0 0 6px;">
                Primeiro as <strong>conectadas</strong> (com patch cord para um switch: cabo ativo, prioridade para identificar), depois as <strong>não conectadas</strong>.
            </p>
            @foreach(['conectadas' => 'Conectadas ao switch', 'nao_conectadas' => 'Não conectadas ao switch'] as $chave => $titulo)
                @php $grupos = $semSala[$chave]; $qtde = $grupos->sum(fn ($l) => $l->count()); @endphp
                @continue(!$qtde)
                <h2 style="font-size: 9.5pt;">{{ $titulo }} <small>· {{ $qtde }} {{ $qtde === 1 ? 'porta' : 'portas' }} sem sala</small></h2>
                <table>
                    @if($comEquip)
                        <colgroup><col style="width: 22mm"><col style="width: 24mm"><col style="width: 26mm"><col style="width: 24mm"><col style="width: 28mm"><col style="width: 34mm"><col></colgroup>
                        <thead><tr><th>Porta</th><th>Tipo de porta</th><th>Switch · porta</th><th>Equipamento</th><th>MAC / IP</th><th>Sala</th><th>Observações</th></tr></thead>
                    @else
                        <colgroup><col style="width: 26mm"><col style="width: 32mm"><col style="width: 34mm"><col style="width: 50mm"><col></colgroup>
                        <thead><tr><th>Porta</th><th>Tipo de porta</th><th>Switch · porta</th><th>Sala</th><th>Observações</th></tr></thead>
                    @endif
                    <tbody>
                        @foreach($grupos as $nome => $portas)
                            <tr class="grupo"><td colspan="{{ $comEquip ? 7 : 5 }}">{{ $nome }} <small>· {{ $portas->count() }} sem sala</small></td></tr>
                            @foreach($portas as $p)
                                @php
                                    $t = $p['vinculo']?->tipoPorta;
                                    $c = $p['conexao'];
                                    $e = $comEquip ? $equipamentos->get($p['patchPanel']->id . ':' . $p['porta']) : null;
                                @endphp
                                <tr class="em-branco">
                                    <td><strong>{{ $p['patchPanel']->rotuloPorta($p['porta']) }}</strong></td>
                                    <td>@if($t)<span class="sw" style="background: {{ $cor($t->cor) }};"></span>{{ $t->nome }}@endif</td>
                                    <td>@if($c){{ $c->networkSwitch?->hostname ?? '?' }} · <strong>{{ $c->porta_switch }}</strong>@else<span class="vazio">—</span>@endif</td>
                                    @if($comEquip)
                                        <td>@if($e)<strong>{{ $e->patrimonio ?: '—' }}</strong>@endif</td>
                                        <td style="font-size: 8pt;">@if($e)<span style="font-family: monospace;">{{ $e->macaddress }}</span>{{ $e->ip ? ' · ' . $e->ip : '' }}@endif</td>
                                    @endif
                                    <td class="anotar"></td>
                                    <td class="obs">{{ $p['vinculo']?->comentario }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @endforeach
        </section>
    @endif
</div>
@endsection
