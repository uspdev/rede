@extends('main')

@section('content')
@php $editando = $tipo->exists; @endphp
<div class="card">
    <div class="card-header">
        <h1>{{ $editando ? 'Editar Tipo de Porta de Switch: ' . $tipo->nome : 'Cadastrar Novo Tipo de Porta de Switch' }}</h1>
    </div>
    <div class="card-body">
        <form action="{{ $editando ? route('tipo-portas-switch.update', ['tipoPortaSwitch' => $tipo]) : route('tipo-portas-switch.store') }}" method="POST">
            @csrf
            @if($editando) @method('PUT') @endif

            <div class="mb-3">
                <label for="nome" class="form-label">Nome *</label>
                <input type="text" class="form-control" id="nome" name="nome"
                       value="{{ old('nome', $tipo->nome) }}" placeholder="Ex.: Acesso, Uplink, Câmeras" required>
            </div>

            @php
                $untaggedAtual = old('rede_untagged_id', $tipo->exists ? $tipo->rede_untagged?->id : null);
                $taggedAtuais = collect(old('redes_tagged', $tipo->exists ? $tipo->redes_tagged->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
                $rotuloRede = fn ($r) => $r->nome . ($r->vlan ? ' — VLAN ' . $r->vlan : '') . ' — ' . $r->iprede . '/' . $r->cidr;
            @endphp

            <div class="mb-3">
                <label for="rede_untagged_id" class="form-label">Rede untagged</label>
                <select class="form-select" id="rede_untagged_id" name="rede_untagged_id" autocomplete="off">
                    <option value="">— nenhuma —</option>
                    @foreach($redes as $r)
                        <option value="{{ $r->id }}" @selected((int) $untaggedAtual === $r->id)>{{ $rotuloRede($r) }}</option>
                    @endforeach
                </select>
                <div class="form-text">Só pode haver uma rede untagged por tipo de porta.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Redes tagged</label>
                <input type="search" class="form-control form-control-sm mb-2" id="filtro-tagged" placeholder="Filtrar redes..." autocomplete="off">
                <div class="border rounded p-2" style="max-height: 260px; overflow-y: auto;" id="lista-tagged">
                    @foreach($redes as $r)
                        <div class="form-check" data-texto="{{ mb_strtolower($rotuloRede($r)) }}">
                            <input class="form-check-input" type="checkbox" name="redes_tagged[]" value="{{ $r->id }}"
                                   id="tagged-{{ $r->id }}" @checked($taggedAtuais->contains($r->id))>
                            <label class="form-check-label" for="tagged-{{ $r->id }}">{{ $rotuloRede($r) }}</label>
                        </div>
                    @endforeach
                </div>
                <div class="form-text">Pode marcar várias. A rede escolhida como untagged não pode ser tagged.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Cor</label>
                @include('partials.cor-picker', ['name' => 'cor', 'valor' => old('cor', $tipo->cor ?? '#0D6EFD'), 'ajuda' => 'Cor usada para identificar a porta no desenho do switch.'])
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('tipo-portas-switch.index') }}" class="btn btn-secondary">Cancelar</a>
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
    const selUntagged = document.getElementById('rede_untagged_id');
    const lista = document.getElementById('lista-tagged');

    // a rede untagged fica desmarcada e bloqueada na lista de tagged
    function travarUntagged() {
        lista.querySelectorAll('input[type=checkbox]').forEach(c => {
            const eUntagged = c.value === selUntagged.value;
            if (eUntagged) c.checked = false;
            c.disabled = eUntagged;
            c.closest('.form-check').title = eUntagged ? 'Já é a rede untagged' : '';
        });
    }
    selUntagged.addEventListener('change', travarUntagged);
    travarUntagged();

    document.getElementById('filtro-tagged').addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        lista.querySelectorAll('.form-check').forEach(d => {
            d.style.display = !q || d.dataset.texto.includes(q) ? '' : 'none';
        });
    });
})();
</script>
@endsection
