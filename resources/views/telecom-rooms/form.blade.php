@extends('main')

@section('content')
@php $editando = $tr->exists; @endphp
<div class="card">
    <div class="card-header">
        <h1 class="h4 mb-0">
            {{ $editando ? 'Editar ' . $tr->nome : 'Nova Telecommunications Room' }}
            <small class="text-muted">· {{ $predio->nome }}</small>
        </h1>
    </div>
    <div class="card-body">
        <p class="text-muted small">A Telecommunications Room é a sala técnica do prédio onde ficam os racks.</p>
        <form action="{{ $editando ? route('telecom-rooms.update', ['telecomRoom' => $tr]) : route('telecom-rooms.store') }}" method="POST">
            @csrf
            @if($editando)
                @method('PUT')
            @else
                <input type="hidden" name="predio_id" value="{{ $predio->id }}">
            @endif

            <div class="mb-3">
                <label for="nome" class="form-label">Nome *</label>
                <input type="text" class="form-control" id="nome" name="nome" required
                       value="{{ old('nome', $tr->nome ?? $sugestao ?? '') }}" placeholder="Ex.: TR 1, TR Térreo">
            </div>

            <div class="mb-3">
                <label for="descricao" class="form-label">Descrição / localização <span class="text-muted font-weight-normal">(opcional)</span></label>
                <textarea class="form-control" id="descricao" name="descricao" rows="3" placeholder="Ex.: 2º andar, ao lado do elevador">{{ old('descricao', $tr->descricao) }}</textarea>
            </div>

            @php $noPonto = (bool) old('nome_no_ponto', $editando ? $tr->nome_no_ponto : false); @endphp
            <div class="mb-3">
                <div class="custom-control custom-switch">
                    <input type="hidden" name="nome_no_ponto" value="0">
                    <input type="checkbox" class="custom-control-input" id="nome_no_ponto" name="nome_no_ponto" value="1" @checked($noPonto)>
                    <label class="custom-control-label" for="nome_no_ponto">Mostrar o nome da TR na identificação dos pontos</label>
                </div>
                <small class="text-muted d-block mt-1">
                    Identificação das portas dos patch panels (rack, plantas, relatórios e PDFs):
                    <strong><code id="exemplo-ponto"></code></strong>.
                    Sem o nome da TR, pontos de racks com o mesmo nome em TRs diferentes ficam iguais (ex.: A-2-18 nas duas).
                </small>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ $editando ? route('telecom-rooms.show', ['telecomRoom' => $tr]) : route('predios.trs', ['predio' => $predio]) }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn {{ $editando ? 'btn-primary' : 'btn-success' }}">{{ $editando ? 'Atualizar' : 'Salvar' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('javascripts_bottom')
@parent
<script>
(function () {
    const nome = document.getElementById('nome'), marcado = document.getElementById('nome_no_ponto'), ex = document.getElementById('exemplo-ponto');
    // mesma regra do sistema: "TR 1" → "TR1", "Favo 10 - LISA" → "Favo10"
    const sigla = t => { const m = t.match(/^\s*([A-Za-zÀ-ÿ]+)[\s\-_.]*(\d+[A-Za-zÀ-ÿ]?)/); return m ? m[1] + m[2] : t.replace(/\s+/g, ''); };
    const atualizar = () => ex.textContent = (marcado.checked && nome.value.trim() ? sigla(nome.value) + '-' : '') + 'A-2-18';
    nome.addEventListener('input', atualizar);
    marcado.addEventListener('change', atualizar);
    atualizar();
})();
</script>
@endsection
