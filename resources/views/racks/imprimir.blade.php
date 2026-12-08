@extends('layouts.relatorio')

{{-- Relatório de patch cords: ligação das portas dos patch panels nos switches, rack a rack (sem salas) --}}

@section('controles')
    <label><input type="checkbox" id="opt-livres" checked> Incluir portas livres</label>
@endsection

@section('folhas')
    @isset($predio)
        {{-- Índice do prédio --}}
        <div class="folha indice">
            <div class="rel-cabecalho">
                <div>
                    <div class="tipo">Relatório de patch cords</div>
                    <h1>{{ $predio->nome }}</h1>
                    <div class="local">Ligação das portas dos patch panels nos switches, por rack</div>
                </div>
                <div class="meta">Gerado em {{ now()->format('d/m/Y H:i') }}</div>
            </div>
            @if(empty($folhas))
                <p class="vazio">Este prédio não tem racks cadastrados.</p>
            @else
                @php $todas = collect($folhas); @endphp
                <div class="rel-resumo">
                    <div><strong>{{ $todas->count() }}</strong><span>racks</span></div>
                    <div><strong>{{ $todas->sum(fn ($f) => $f['patchPanels']->count()) }}</strong><span>patch panels</span></div>
                    <div><strong>{{ $todas->sum(fn ($f) => $f['switches']->count()) }}</strong><span>switches</span></div>
                    <div><strong>{{ $todas->sum(fn ($f) => $f['conexoesSW']->count()) }}</strong><span>patch cords</span></div>
                </div>
                <table>
                    <colgroup><col style="width: 10mm"><col style="width: 50mm"><col><col style="width: 24mm"><col style="width: 22mm"><col style="width: 24mm"></colgroup>
                    <thead><tr><th class="num">#</th><th>TR</th><th>Rack</th><th class="num">Patch panels</th><th class="num">Switches</th><th class="num">Patch cords</th></tr></thead>
                    <tbody>
                        @foreach($folhas as $i => $f)
                            <tr>
                                <td class="num">{{ $i + 1 }}</td>
                                <td>{{ $f['rack']->telecomRoom?->nome ?? '—' }}</td>
                                <td><strong>{{ $f['rack']->nome }}</strong></td>
                                <td class="num">{{ $f['patchPanels']->count() }}</td>
                                <td class="num">{{ $f['switches']->count() }}</td>
                                <td class="num">{{ $f['conexoesSW']->count() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endisset

    @foreach($folhas as $f)
        @include('racks.partials.conferencia', $f)
    @endforeach
@endsection
