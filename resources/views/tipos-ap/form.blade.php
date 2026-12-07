@extends('main')

@section('content')
@php
    $editando = $tipo->exists;
    $campo = fn ($nome, $rotulo, $unidade, $step = '0.1') => compact('nome', 'rotulo', 'unidade', 'step');
    $pares = [
        ['Potência máxima de transmissão', 'potencia', 'dBm', 'Porta/cadeia + ganho de combinação ("Peak Transmit Power").'],
        ['Ganho da antena', 'ganho', 'dBi', 'Ganho máximo da antena.'],
        ['Sensibilidade de recepção', 'sensibilidade', 'dBm', 'MCS0 em 20 MHz: abaixo disso o AP não entende o cliente.'],
        ['Perda atrás do AP (montagem na parede)', 'atenuacao_traseira', 'dB', 'Quanto o sinal cai atrás do AP quando ele está na parede. Raramente vem no datasheet: é uma estimativa.'],
    ];
@endphp
<div class="card">
    <div class="card-header bg-usp">
        <span class="h4 mb-0 text-dark"><i class="fas fa-wifi"></i> {{ $editando ? 'Editar' : 'Novo' }} tipo de AP</span>
    </div>
    <div class="card-body">
        @unless($editando)
            <div class="alert alert-info small">Os valores já vêm preenchidos com os do <strong>RUCKUS R650</strong> (datasheet). Ajuste para outro modelo.</div>
        @endunless
        <form action="{{ $editando ? route('tipos-ap.update', ['tipoAp' => $tipo]) : route('tipos-ap.store') }}" method="POST" style="max-width: 760px;">
            @csrf
            @if($editando) @method('PUT') @endif
            <div class="row g-3 mb-2">
                <div class="col-md-5">
                    <label class="form-label" for="fabricante">Fabricante</label>
                    <input type="text" class="form-control" id="fabricante" name="fabricante" value="{{ old('fabricante', $tipo->fabricante) }}">
                </div>
                <div class="col-md-7">
                    <label class="form-label" for="nome">Modelo *</label>
                    <input type="text" class="form-control" id="nome" name="nome" value="{{ old('nome', $tipo->nome) }}" required>
                </div>
            </div>

            @php
                $redesAtuais = collect(old('redes', $editando ? $tipo->redes->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
                $rotuloRede = fn ($r) => $r->nome . ($r->vlan ? ' — VLAN ' . $r->vlan : '') . ' — ' . $r->iprede . '/' . $r->cidr;
            @endphp
            <div class="mb-2 mt-3">
                <label class="form-label">Redes dos APs</label>
                <input type="search" class="form-control form-control-sm mb-2" id="filtro-redes" placeholder="Filtrar redes..." autocomplete="off">
                <div class="border rounded p-2" style="max-height: 220px; overflow-y: auto;" id="lista-redes">
                    @foreach($redes as $r)
                        <div class="form-check" data-texto="{{ mb_strtolower($rotuloRede($r)) }}">
                            <input class="form-check-input" type="checkbox" name="redes[]" value="{{ $r->id }}" id="rede-{{ $r->id }}" @checked($redesAtuais->contains($r->id))>
                            <label class="form-check-label" for="rede-{{ $r->id }}">{{ $rotuloRede($r) }}</label>
                        </div>
                    @endforeach
                </div>
                <div class="form-text">Os APs deste tipo são escolhidos entre os equipamentos destas redes.</div>
            </div>

            <table class="table table-sm align-middle mt-3">
                <thead class="table-light">
                    <tr><th>Parâmetro</th><th style="width: 150px;">2,4 GHz</th><th style="width: 150px;">5 GHz</th></tr>
                </thead>
                <tbody>
                    @foreach($pares as [$rotulo, $base, $unidade, $ajuda])
                        <tr>
                            <td>{{ $rotulo }}<div class="form-text mt-0">{{ $ajuda }}</div></td>
                            @foreach(['2g', '5g'] as $banda)
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.1" class="form-control" name="{{ $base }}_{{ $banda }}" value="{{ old($base . '_' . $banda, $tipo->{$base . '_' . $banda}) }}" required>
                                        <span class="input-group-text">{{ $unidade }}</span>
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="observacao">Observação</label>
                    <textarea class="form-control" id="observacao" name="observacao" rows="2">{{ old('observacao', $tipo->observacao) }}</textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="{{ route('tipos-ap.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn {{ $editando ? 'btn-primary' : 'btn-success' }}">{{ $editando ? 'Atualizar' : 'Salvar' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('javascripts_bottom')
@parent
<script>
document.getElementById('filtro-redes').addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#lista-redes .form-check').forEach(d => {
        d.style.display = !q || d.dataset.texto.includes(q) ? '' : 'none';
    });
});
</script>
@endsection
