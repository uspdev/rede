@extends('main')

@section('content')
<script src="https://unpkg.com/@panzoom/panzoom@4.5.1/dist/panzoom.min.js"></script>
<style>
    .ro-grid { display: grid; grid-template-columns: minmax(340px, 440px) 1fr; gap: 16px; align-items: start; }
    @media (max-width: 991px) { .ro-grid { grid-template-columns: 1fr; } }
    .ro-lista { max-height: 300px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 6px; padding: 4px 8px; background: #fbfcfd; }
    .ro-lista label { display: flex; align-items: center; gap: 6px; margin: 0; padding: 2px 0; font-size: 13px; cursor: pointer; }
    .ro-lista .grupo { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; margin: 6px 0 2px; display: flex; justify-content: space-between; }
    .ro-lista .grupo a { text-transform: none; font-weight: 400; }
    .ro-sec h6 { display: flex; justify-content: space-between; align-items: baseline; margin: 14px 0 4px; }
    .ro-sec h6 small a { margin-left: 6px; }
    .tri { display: inline-block; width: 0; height: 0; border-left: 5px solid transparent; border-right: 5px solid transparent; border-bottom: 9px solid var(--cor); }
    #ro-viewport { position: sticky; top: 8px; height: 78vh; overflow: hidden; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; }
    #ro-alvo { position: relative; width: 100%; transform-origin: 0 0; cursor: grab; }
    /* fora do relatório: apagado; dentro: destacado */
    #ro-alvo .ro-off { opacity: .22; }
    #ro-alvo .marker-item, #ro-alvo .percurso-num { cursor: pointer !important; }
    #ro-alvo .marker-item.ro-on .marker-icone { filter: drop-shadow(0 0 2px #16a34a) drop-shadow(0 0 3px #16a34a); }
    #ro-alvo .marker-item.ro-on .marker-label { color: #14532d !important; }
    #ro-alvo .planta-percursos polyline { pointer-events: stroke; cursor: pointer; }
    #ro-alvo g.percurso.ro-off { opacity: .2; }
    .ro-dica { position: absolute; left: 8px; top: 8px; z-index: 50; background: rgba(255,255,255,.92); border-radius: 4px; padding: 3px 8px; font-size: 12px; color: #334155; box-shadow: 0 1px 3px rgba(0,0,0,.15); pointer-events: none; }
</style>

<div class="d-flex justify-content-between align-items-center mt-3 mb-2">
    <h4 class="mb-0"><i class="fas fa-hard-hat"></i> {{ $relatorio->exists ? 'Editar relatório de obra' : 'Novo relatório de obra' }}
        <small class="text-muted">· {{ $planta->predio?->nome }} · {{ $planta->name }}</small></h4>
    <div>
        @if($relatorio->exists)
            <a href="{{ route('obras.show', $relatorio) }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-eye"></i> Ver</a>
            <a href="{{ route('obras.imprimir', $relatorio) }}" target="_blank" class="btn btn-outline-primary btn-sm"><i class="fas fa-print"></i> PDF</a>
        @endif
        <a href="{{ route('predios.relatorios-obra', ['predio' => $planta->predio_id]) }}" class="btn btn-secondary btn-sm">Voltar</a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ $relatorio->exists ? route('relatorios-obra.update', $relatorio) : route('relatorios-obra.store') }}" id="ro-form">
    @csrf
    @if($relatorio->exists) @method('PUT') @endif
    <input type="hidden" name="planta_id" value="{{ $planta->id }}">

    <div class="ro-grid">
        <div>
            <div class="form-group mb-2">
                <label for="titulo" class="font-weight-bold mb-1">Título *</label>
                <input type="text" name="titulo" id="titulo" class="form-control" required maxlength="255"
                       placeholder="Ex.: Reforma do subsolo — salas S-01 a S-05" value="{{ old('titulo', $relatorio->titulo) }}">
            </div>
            <div class="form-group mb-2">
                <label for="empresa" class="font-weight-bold mb-1">Empresa / responsável <small class="text-muted">(opcional)</small></label>
                <input type="text" name="empresa" id="empresa" class="form-control" maxlength="255" value="{{ old('empresa', $relatorio->empresa) }}">
            </div>
            <div class="form-group mb-2">
                <label for="descricao" class="font-weight-bold mb-1">Descrição / orientações <small class="text-muted">(opcional)</small></label>
                <textarea name="descricao" id="descricao" class="form-control" rows="4" placeholder="O que será feito, prazos, cuidados, contato…">{{ old('descricao', $relatorio->descricao) }}</textarea>
            </div>

            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="ativo" name="ativo" value="1" {{ old('ativo', $relatorio->ativo) ? 'checked' : '' }}>
                <label class="custom-control-label" for="ativo"><strong>Ativo</strong> — aparece na página inicial e abre sem login</label>
            </div>
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="enquadrar" name="enquadrar" value="1" {{ old('enquadrar', $relatorio->enquadrar) ? 'checked' : '' }}>
                <label class="custom-control-label" for="enquadrar">Enquadrar na região da obra (em vez da planta inteira)</label>
            </div>
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="mostrar_outras_salas" name="mostrar_outras_salas" value="1" {{ old('mostrar_outras_salas', $relatorio->mostrar_outras_salas) ? 'checked' : '' }}>
                <label class="custom-control-label" for="mostrar_outras_salas">Mostrar os nomes das outras salas (para orientação)</label>
            </div>

            {{-- Salas --}}
            <div class="ro-sec">
                <h6>Salas / ambientes <small class="text-muted"><span id="n-salas">0</span>/{{ $salas->count() }}
                    <a href="#" data-todos="salas">todas</a><a href="#" data-nenhum="salas">nenhuma</a></small></h6>
                <div class="ro-lista">
                    @forelse($salas as $s)
                        <label title="{{ $s->x === null ? 'Sala sem posição na planta' : '' }}">
                            <input type="checkbox" name="salas[]" value="{{ $s->id }}" class="ck-sala" data-id="{{ $s->id }}" {{ in_array($s->id, $selSalas) ? 'checked' : '' }}>
                            {{ $s->nome }}
                            @php $n = $pontos->where('sala_id', $s->id)->count(); @endphp
                            @if($n)<small class="text-muted">({{ $n }} ponto{{ $n > 1 ? 's' : '' }})</small>@endif
                            @if($s->x === null)<small class="text-warning">sem posição</small>@endif
                        </label>
                    @empty
                        <div class="text-muted small py-1">Nenhuma sala nesta planta.</div>
                    @endforelse
                </div>
                <small class="text-muted">Marcar uma sala marca também os pontos dela.</small>
            </div>

            {{-- Pontos --}}
            <div class="ro-sec">
                <h6>Pontos de rede <small class="text-muted"><span id="n-pontos">0</span>/{{ $pontos->count() }}
                    <a href="#" data-todos="pontos">todos</a><a href="#" data-nenhum="pontos">nenhum</a></small></h6>
                <div class="ro-lista">
                    @forelse($pontos->groupBy(fn ($p) => $p->sala?->nome ?? 'Sem sala')->sortKeys(SORT_NATURAL | SORT_FLAG_CASE) as $nomeSala => $grupo)
                        <div class="grupo"><span>{{ $nomeSala }}</span><a href="#" data-grupo="{{ $loop->index }}">alternar</a></div>
                        @foreach($grupo as $p)
                            <label>
                                <input type="checkbox" name="pontos[]" value="{{ $p->id }}" class="ck-ponto" data-id="{{ $p->id }}" data-sala="{{ $p->sala_id }}" data-grupo="{{ $loop->parent->index }}" {{ in_array($p->id, $selPontos) ? 'checked' : '' }}>
                                <span class="tri" style="--cor: {{ $p->tipoPorta?->cor ?: '#ef4444' }}"></span>
                                <strong>{{ $p->rotulo }}</strong>
                                <small class="text-muted">{{ $p->tipoPorta?->nome }}</small>
                            </label>
                        @endforeach
                    @empty
                        <div class="text-muted small py-1">Nenhum ponto posicionado nesta planta.</div>
                    @endforelse
                </div>
            </div>

            {{-- Infraestrutura --}}
            <div class="ro-sec">
                <h6>Eletrocalhas, canaletas e dutos <small class="text-muted"><span id="n-percursos">0</span>/{{ $percursos->count() }}
                    <a href="#" data-todos="percursos">todos</a><a href="#" data-nenhum="percursos">nenhum</a></small></h6>
                <div class="ro-lista">
                    @forelse($percursos as $i => $pc)
                        @php $e = $pc->estilo(); @endphp
                        <label>
                            <input type="checkbox" name="percursos[]" value="{{ $pc->id }}" class="ck-percurso" data-id="{{ $pc->id }}" {{ in_array($pc->id, $selPercursos) ? 'checked' : '' }}>
                            <span style="display:inline-flex; align-items:center; justify-content:center; min-width:18px; height:18px; border-radius:9px; background: {{ $e['cor'] }}; color:#fff; font-size:11px; font-weight:700;">{{ $i + 1 }}</span>
                            {{ $e['nome'] }}
                            <small class="text-muted text-truncate">{{ $pc->descricao }}@if($planta->temEscala()) · {{ number_format($planta->comprimentoMetros($pc->pontos ?? []) ?? 0, 1, ',', '.') }} m @endif</small>
                        </label>
                    @empty
                        <div class="text-muted small py-1">Nenhuma infraestrutura desenhada nesta planta.
                            <a href="{{ route('plantas.percursos', ['planta' => $planta]) }}">Desenhar</a></div>
                    @endforelse
                </div>
            </div>

            <div class="d-flex justify-content-end mt-3" style="gap: 8px;">
                <a href="{{ route('predios.relatorios-obra', ['predio' => $planta->predio_id]) }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Salvar relatório</button>
            </div>
        </div>

        {{-- Planta: clique para incluir/tirar --}}
        <div id="ro-viewport">
            <div class="ro-dica">Clique numa sala, ponto ou percurso para incluir/tirar · roda do mouse: zoom · arraste: mover</div>
            @php $recorte = $planta->estilosRecorte(); @endphp
            <div id="ro-alvo">
                <div class="planta-moldura" style="{{ $recorte['moldura'] }}">
                    <div class="planta-camada" style="{{ $recorte['camada'] }}">
                        <img id="ro-img" src="{{ route('plantas.show', ['predio' => $planta->predio_id, 'planta' => $planta]) }}"
                             style="width: 100%; height: {{ $planta->recorteValido() ? '100%' : 'auto' }}; display: block; user-select: none;" draggable="false" alt="{{ $planta->name }}">
                        @include('plantas.partials.percursos', ['percursos' => $percursos, 'numerar' => true])
                        @include('plantas.partials.markers', ['markers' => $pontos])
                        @include('salas.partials.markers', ['salas' => $salas->whereNotNull('x')])
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
(function () {
    const alvo = document.getElementById('ro-alvo');
    const viewport = document.getElementById('ro-viewport');
    const ck = (tipo, id) => document.querySelector(`.ck-${tipo}[data-id="${id}"]`);

    // ---- estado visual na planta ----
    function pintar() {
        alvo.querySelectorAll('.marker-ponto').forEach(m => {
            const c = ck('ponto', m.dataset.id), on = !!(c && c.checked);
            m.classList.toggle('ro-on', on); m.classList.toggle('ro-off', !on);
        });
        alvo.querySelectorAll('.marker-sala').forEach(m => {
            const c = ck('sala', m.dataset.id), on = !!(c && c.checked);
            m.classList.toggle('ro-on', on); m.classList.toggle('ro-off', !on);
        });
        alvo.querySelectorAll('g.percurso, .percurso-num').forEach(g => {
            const c = ck('percurso', g.dataset.id), on = !!(c && c.checked);
            g.classList.toggle('ro-off', !on);
        });
        ['salas', 'pontos', 'percursos'].forEach(t => {
            document.getElementById('n-' + t).textContent = document.querySelectorAll(`.ck-${t.replace(/s$/, '')}:checked`).length;
        });
    }

    // marcar/desmarcar uma sala leva junto os pontos dela
    function salaMudou(c) {
        document.querySelectorAll(`.ck-ponto[data-sala="${c.dataset.id}"]`).forEach(p => p.checked = c.checked);
    }
    document.querySelectorAll('.ck-sala').forEach(c => c.addEventListener('change', () => { salaMudou(c); pintar(); }));
    document.querySelectorAll('.ck-ponto, .ck-percurso').forEach(c => c.addEventListener('change', pintar));

    document.querySelectorAll('[data-todos], [data-nenhum]').forEach(a => a.addEventListener('click', e => {
        e.preventDefault();
        const t = a.dataset.todos || a.dataset.nenhum, valor = !!a.dataset.todos;
        document.querySelectorAll(`.ck-${t.replace(/s$/, '')}`).forEach(c => { c.checked = valor; if (t === 'salas') salaMudou(c); });
        pintar();
    }));
    document.querySelectorAll('a[data-grupo]').forEach(a => a.addEventListener('click', e => {
        e.preventDefault();
        const cs = [...document.querySelectorAll(`.ck-ponto[data-grupo="${a.dataset.grupo}"]`)];
        const valor = !cs.every(c => c.checked);
        cs.forEach(c => c.checked = valor);
        pintar();
    }));

    // ---- zoom/arraste; clique (sem arrastar) alterna o item ----
    let pz, inicio = null;
    function iniciar() {
        pz = Panzoom(alvo, { maxScale: 8, minScale: 0.8, contain: 'outside' });
        viewport.addEventListener('wheel', pz.zoomWithWheel);
        setTimeout(() => pz.reset(), 50);
    }
    const img = document.getElementById('ro-img');
    img.complete ? iniciar() : img.addEventListener('load', iniciar);

    viewport.addEventListener('pointerdown', e => { inicio = [e.clientX, e.clientY]; }, true);
    viewport.addEventListener('click', e => {
        if (inicio && Math.hypot(e.clientX - inicio[0], e.clientY - inicio[1]) > 5) return; // foi arraste
        let alvoClique = e.target.closest('.marker-ponto, .marker-sala, .percurso-num, g.percurso');
        if (!alvoClique) {
            // ícones e nomes não recebem clique (pointer-events: none): procura o marcador sob o cursor
            const folga = 4;
            alvoClique = [...alvo.querySelectorAll('.marker-ponto, .marker-sala')].find(m =>
                [...m.querySelectorAll('.marker-icone, .marker-label, svg:not(.marker-linha)')].some(el => {
                    const r = el.getBoundingClientRect();
                    return r.width && e.clientX >= r.left - folga && e.clientX <= r.right + folga
                        && e.clientY >= r.top - folga && e.clientY <= r.bottom + folga;
                }));
        }
        if (!alvoClique) return;
        const tipo = alvoClique.classList.contains('marker-ponto') ? 'ponto'
            : alvoClique.classList.contains('marker-sala') ? 'sala' : 'percurso';
        const c = ck(tipo, alvoClique.dataset.id);
        if (!c) return;
        c.checked = !c.checked;
        if (tipo === 'sala') salaMudou(c);
        pintar();
        c.closest('label').scrollIntoView({ block: 'nearest' });
    });

    pintar();
})();
</script>
@endsection
