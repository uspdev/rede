@extends('main')

@section('content')
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-network-wired"></i> Switches fora dos racks</h1>
            <a href="/modelo-switches" class="btn btn-secondary btn-sm">Voltar aos modelos</a>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-2">
            Equipamentos ativos nas redes dos modelos de switch
            ({{ $modelos->flatMap->redes->unique('id')->pluck('nome')->join(', ') ?: 'nenhuma rede associada' }})
            que ainda não foram cadastrados como switch num rack.
            Escolha o modelo e o rack para abrir o cadastro já preenchido.
        </p>

        @if($equipamentos->isEmpty())
            <div class="alert alert-success mb-0"><i class="fas fa-check-circle"></i> Todos os equipamentos dessas redes já estão em racks.</div>
        @else
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge badge-danger" style="font-size: .9rem;">{{ $equipamentos->count() }}</span>
                <input type="search" class="form-control form-control-sm" id="filtro" style="max-width: 300px;" placeholder="Filtrar por patrimônio, IP, MAC, local..." autocomplete="off">
                <small class="text-muted" id="contagem"></small>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle" id="tabela">
                    <thead class="table-light">
                        <tr>
                            <th>Equipamento</th><th>IP</th><th>MAC</th><th>Rede</th><th>Local / descrição</th>
                            <th style="width: 200px;">Modelo</th><th style="width: 260px;">Rack</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($equipamentos as $e)
                            @php $opcoes = $modelosPorRede[$e->rede_id] ?? collect(); @endphp
                            <tr data-texto="{{ mb_strtolower(implode(' ', [$e->patrimonio, $e->ip, $e->macaddress, $e->local, $e->descricao])) }}">
                                <td><a href="{{ route('equipamentos.show', ['equipamento' => $e]) }}"><strong>{{ $e->rotulo }}</strong></a></td>
                                <td>{{ $e->ip }}</td>
                                <td><code>{{ $e->macaddress }}</code></td>
                                <td><small>{{ $e->rede?->nome }}</small></td>
                                <td class="small">
                                    @if($e->local)<strong>{{ $e->local }}</strong><br>@endif
                                    <span class="text-muted">{{ \Illuminate\Support\Str::limit($e->descricao, 80) }}</span>
                                </td>
                                <td>
                                    <select class="form-control form-control-sm sel-modelo" autocomplete="off">
                                        @if($opcoes->count() > 1)<option value="">Modelo...</option>@endif
                                        @foreach($opcoes as $m)
                                            <option value="{{ $m->id }}" @selected($e->modelo_switch_id === $m->id)>{{ $m->fabricante }} {{ $m->nome }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select class="form-control form-control-sm sel-rack" autocomplete="off">
                                        <option value="">Rack...</option>
                                        @foreach($racks as $rack)
                                            <option value="{{ $rack->id }}" @selected($e->rack_id === $rack->id)>{{ $rack->predio?->nome }} · {{ $rack->telecomRoom?->nome ? $rack->telecomRoom->nome . ' · ' : '' }}{{ $rack->nome }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-success btn-sm btn-cadastrar" data-equipamento="{{ $e->id }}" disabled>
                                        <i class="fas fa-plus"></i> Cadastrar
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@section('javascripts_bottom')
@parent
<script>
(function () {
    const CRIAR = @json(route('switches.create'));
    const filtro = document.getElementById('filtro');
    if (!filtro) return;
    const linhas = [...document.querySelectorAll('#tabela tbody tr')];

    filtro.addEventListener('input', () => {
        const q = filtro.value.trim().toLowerCase();
        let n = 0;
        linhas.forEach(tr => { const ok = !q || tr.dataset.texto.includes(q); tr.style.display = ok ? '' : 'none'; if (ok) n++; });
        document.getElementById('contagem').textContent = q ? `${n} encontrado(s)` : '';
    });

    // o botão só libera com modelo e rack escolhidos
    linhas.forEach(tr => {
        const modelo = tr.querySelector('.sel-modelo'), rack = tr.querySelector('.sel-rack'), btn = tr.querySelector('.btn-cadastrar');
        const atualizar = () => btn.disabled = !(modelo.value && rack.value);
        modelo.addEventListener('change', atualizar);
        rack.addEventListener('change', atualizar);
        atualizar();
        btn.addEventListener('click', () => {
            const p = new URLSearchParams({ modelo_switch_id: modelo.value, rack_id: rack.value, equipamento_id: btn.dataset.equipamento });
            window.location = `${CRIAR}?${p}`;
        });
    });
})();
</script>
@endsection
