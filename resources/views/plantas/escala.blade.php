@extends('main')

@section('content')
<script src="https://unpkg.com/@panzoom/panzoom@4.5.1/dist/panzoom.min.js"></script>
@php
    $recorte = $planta->estilosRecorte();
    $dim = $planta->dimensoesMetros();
@endphp
<style>
    .es-layout { display: flex; gap: 12px; align-items: stretch; }
    #viewport { position: relative; flex: 1; height: 76vh; overflow: hidden; border: 1px solid #ccc; background: #f8fafc; border-radius: 6px; }
    #viewport.marcando, #viewport.marcando #panzoom-target { cursor: crosshair; }
    .es-lado { width: 300px; flex: 0 0 300px; display: flex; flex-direction: column; gap: 10px; }
    #es-svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; pointer-events: none; z-index: 5; }
    #es-svg line { vector-effect: non-scaling-stroke; }
    .es-ponto { position: absolute; z-index: 6; width: 12px; height: 12px; margin: -6px 0 0 -6px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 0 0 1px rgba(0,0,0,.5); pointer-events: none; transform: scale(var(--es-inv, 1)); }
    .es-rotulo { position: absolute; z-index: 7; transform: translate(-50%, -150%) scale(var(--es-inv, 1)); transform-origin: 50% 150%; background: rgba(15,23,42,.88); color: #fff; font: 600 12px/1.2 system-ui, sans-serif; padding: 3px 7px; border-radius: 4px; white-space: nowrap; pointer-events: none; }
    .es-modo.ativo { box-shadow: 0 0 0 3px rgba(13,110,253,.35); font-weight: 600; }
    .es-toast { position: fixed; right: 20px; bottom: 20px; z-index: 1090; padding: 10px 14px; border-radius: 6px; color: #fff; font-size: 14px; background: #198754; opacity: 0; transform: translateY(10px); transition: opacity .2s, transform .2s; pointer-events: none; }
    .es-toast.show { opacity: 1; transform: none; }
    .es-toast.err { background: #dc3545; }
</style>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
    <div>
        <h1 class="h4 mb-0"><i class="fas fa-ruler-combined"></i> Escala: {{ $planta->name }}</h1>
        <small class="text-muted">{{ $planta->predio?->nome }}</small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('plantas.wifi', ['planta' => $planta]) }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-wifi"></i> Mapa de cobertura</a>
        <a href="{{ route('plantas.index', ['predio' => $planta->predio_id]) }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>
    </div>
</div>

<div class="es-layout">
    <div id="viewport">
        <div id="panzoom-target" style="position: relative; width: 100%; transform-origin: 0 0; cursor: grab;">
            <div class="planta-moldura" style="{{ $recorte['moldura'] }}">
                <div class="planta-camada" id="es-camada" style="{{ $recorte['camada'] }}">
                    <img id="svg-image" src="{{ route('plantas.show', ['predio' => $planta->predio_id, 'planta' => $planta]) }}"
                         style="width: 100%; height: {{ $planta->recorteValido() ? '100%' : 'auto' }}; display: block; user-select: none;" draggable="false" alt="{{ $planta->name }}">
                    <svg id="es-svg" viewBox="0 0 100 100" preserveAspectRatio="none"></svg>
                    <div id="es-marcas"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="es-lado">
        <div class="card">
            <div class="card-body">
                <strong class="small d-block mb-2">Escala atual</strong>
                <div id="es-atual" class="small">
                    @if($planta->temEscala())
                        Planta inteira ≈ <strong>{{ number_format($dim[0], 1, ',', '.') }} × {{ number_format($dim[1], 1, ',', '.') }} m</strong>
                    @else
                        <span class="text-danger">Sem escala definida.</span> Sem ela não dá para calcular distâncias nem a cobertura Wi-Fi.
                    @endif
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="d-flex gap-2 mb-2">
                    <button type="button" class="btn btn-light btn-sm es-modo" data-modo="calibrar"><i class="fas fa-ruler-horizontal"></i> Definir escala</button>
                    <button type="button" class="btn btn-light btn-sm es-modo" data-modo="medir" @disabled(!$planta->temEscala())><i class="fas fa-ruler"></i> Medir</button>
                </div>
                <div id="es-instrucao" class="small text-muted">
                    Escolha <strong>Definir escala</strong> e clique em dois pontos cuja distância real você conhece
                    (ex.: as pontas de uma parede ou de uma cota). Arrastar continua movendo a planta.
                </div>
                <div id="es-form" style="display: none;" class="mt-2">
                    <label class="small fw-bold mb-1" for="es-metros">Distância real entre os dois pontos</label>
                    <div class="input-group input-group-sm mb-2">
                        <input type="number" step="0.01" min="0.1" id="es-metros" class="form-control" placeholder="ex.: 7,5">
                        <span class="input-group-text">m</span>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary btn-sm" id="es-cancelar">Cancelar</button>
                        <button type="button" class="btn btn-primary btn-sm" id="es-salvar">Salvar escala</button>
                    </div>
                </div>
                <div class="small text-muted mt-2">Quanto mais distantes os dois pontos, mais precisa a escala. Use a régua para conferir outra medida conhecida.</div>
            </div>
        </div>
    </div>
</div>
<div class="es-toast" id="es-toast"></div>
@endsection

@section('javascripts_bottom')
<script>
(function () {
    const VB = @json($viewBox);
    let escala = @json($planta->escala_m_por_unidade);   // metros por unidade do desenho
    let calib = @json($planta->calibracao);
    const URL_SALVAR = @json(route('plantas.escala.salvar', ['planta' => $planta]));
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const viewport = document.getElementById('viewport');
    const alvo = document.getElementById('panzoom-target');
    const img = document.getElementById('svg-image');
    const svg = document.getElementById('es-svg');
    const marcas = document.getElementById('es-marcas');
    const form = document.getElementById('es-form');
    const metros = document.getElementById('es-metros');
    let panzoom, modo = null, pontos = [];

    function toast(msg, erro) {
        const t = document.getElementById('es-toast');
        t.textContent = msg;
        t.className = 'es-toast show' + (erro ? ' err' : '');
        clearTimeout(toast._t);
        toast._t = setTimeout(() => t.className = 'es-toast', 2600);
    }
    const pct = (cx, cy) => {
        const r = img.getBoundingClientRect();
        return { x: (cx - r.left) / r.width * 100, y: (cy - r.top) / r.height * 100 };
    };
    const metrosEntre = (a, b) => Math.hypot((b.x - a.x) / 100 * VB[2], (b.y - a.y) / 100 * VB[3]) * escala;
    const fmt = m => m.toLocaleString('pt-BR', { maximumFractionDigits: m < 10 ? 2 : 1 }) + ' m';

    // Desenha uma linha entre dois pontos (em %), com bolinhas e um rótulo no meio
    function desenhar(a, b, cor, texto) {
        svg.innerHTML = '';
        marcas.innerHTML = '';
        const ponto = p => {
            const d = document.createElement('div');
            d.className = 'es-ponto';
            d.style.left = p.x + '%'; d.style.top = p.y + '%'; d.style.background = cor;
            marcas.appendChild(d);
        };
        if (a) ponto(a);
        if (a && b) {
            ponto(b);
            const l = document.createElementNS('http://www.w3.org/2000/svg', 'line');
            Object.entries({ x1: a.x, y1: a.y, x2: b.x, y2: b.y, stroke: cor, 'stroke-width': 3, 'stroke-dasharray': '8 5' })
                .forEach(([k, v]) => l.setAttribute(k, v));
            svg.appendChild(l);
            if (texto) {
                const r = document.createElement('div');
                r.className = 'es-rotulo';
                r.style.left = (a.x + b.x) / 2 + '%'; r.style.top = (a.y + b.y) / 2 + '%';
                r.textContent = texto;
                marcas.appendChild(r);
            }
        }
        ajustarInverso();
    }
    // bolinhas e rótulos mantêm o tamanho na tela com qualquer zoom
    function ajustarInverso() {
        if (panzoom) marcas.style.setProperty('--es-inv', 1 / panzoom.getScale());
    }

    function mostrarCalibracaoSalva() {
        if (calib && calib.x1 !== undefined) {
            desenhar({ x: +calib.x1, y: +calib.y1 }, { x: +calib.x2, y: +calib.y2 }, '#0d6efd', `escala: ${fmt(+calib.metros)}`);
        }
    }

    function setModo(m) {
        modo = modo === m ? null : m;
        pontos = [];
        form.style.display = 'none';
        viewport.classList.toggle('marcando', !!modo);
        document.querySelectorAll('.es-modo').forEach(b => b.classList.toggle('ativo', b.dataset.modo === modo));
        document.getElementById('es-instrucao').innerHTML = modo === 'calibrar'
            ? 'Clique no <strong>primeiro ponto</strong>.'
            : modo === 'medir' ? 'Clique em dois pontos para medir. <kbd>Esc</kbd> sai.' : 'Escolha <strong>Definir escala</strong> ou <strong>Medir</strong>.';
        if (!modo) mostrarCalibracaoSalva(); else desenhar(null, null);
    }
    document.querySelectorAll('.es-modo').forEach(b => b.addEventListener('click', () => setModo(b.dataset.modo)));

    function clique(cx, cy) {
        if (!modo) return;
        const p = pct(cx, cy);
        if (p.x < 0 || p.x > 100 || p.y < 0 || p.y > 100) return;
        if (pontos.length >= 2) pontos = [];
        pontos.push(p);
        if (pontos.length === 1) {
            desenhar(p, null, modo === 'calibrar' ? '#0d6efd' : '#dc3545');
            document.getElementById('es-instrucao').innerHTML = 'Agora clique no <strong>segundo ponto</strong>.';
            return;
        }
        const [a, b] = pontos;
        if (modo === 'medir') {
            desenhar(a, b, '#dc3545', fmt(metrosEntre(a, b)));
            document.getElementById('es-instrucao').innerHTML = `Distância: <strong>${fmt(metrosEntre(a, b))}</strong>. Clique de novo para outra medida.`;
        } else {
            desenhar(a, b, '#0d6efd');
            document.getElementById('es-instrucao').innerHTML = 'Informe a distância real entre os dois pontos.';
            form.style.display = '';
            metros.value = '';
            metros.focus();
        }
    }

    document.getElementById('es-cancelar').addEventListener('click', () => setModo(null));
    document.getElementById('es-salvar').addEventListener('click', async () => {
        const m = parseFloat(String(metros.value).replace(',', '.'));
        if (!(m > 0)) { toast('Informe a distância em metros.', true); return; }
        const [a, b] = pontos;
        const r = await fetch(URL_SALVAR, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ x1: a.x, y1: a.y, x2: b.x, y2: b.y, metros: m }),
        });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) { toast(j.message || 'Erro ao salvar a escala.', true); return; }
        escala = j.escala;
        calib = { x1: a.x, y1: a.y, x2: b.x, y2: b.y, metros: m };
        document.getElementById('es-atual').innerHTML = `Planta inteira ≈ <strong>${j.largura_m.toLocaleString('pt-BR')} × ${j.altura_m.toLocaleString('pt-BR')} m</strong>`;
        document.querySelector('.es-modo[data-modo=medir]').disabled = false;
        toast('Escala salva. Use "Medir" para conferir outra medida conhecida.');
        modo = null;
        setModo('medir');
    });
    metros.addEventListener('keydown', e => { if (e.key === 'Enter') document.getElementById('es-salvar').click(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && modo) setModo(null); });

    function iniciar() {
        panzoom = Panzoom(alvo, { maxScale: 15, minScale: 0.8, contain: 'outside' });
        setTimeout(() => panzoom.reset(), 50);
        viewport.addEventListener('wheel', panzoom.zoomWithWheel);
        alvo.addEventListener('panzoomchange', ajustarInverso);
        // clique (sem arrastar) marca um ponto; arrastar move a planta
        let ini = null;
        // fase de captura: o Panzoom interrompe a propagação do pointerdown na planta
        viewport.addEventListener('pointerdown', e => { ini = { x: e.clientX, y: e.clientY }; }, true);
        document.addEventListener('pointerup', e => {
            if (ini && Math.hypot(e.clientX - ini.x, e.clientY - ini.y) < 5) clique(e.clientX, e.clientY);
            ini = null;
        }, true);
        mostrarCalibracaoSalva();
    }
    if (img.complete) iniciar(); else img.addEventListener('load', iniciar);
})();
</script>
@endsection
