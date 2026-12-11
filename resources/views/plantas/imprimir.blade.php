@php
    // $itens: uma entrada por planta (dados vindos de PlantaController::dadosImpressao)
    $varias = count($itens) > 1 || $predio;
    $temInfra = collect($itens)->contains(fn ($i) => $i['percursos']->isNotEmpty());
    $semRecorte = collect($itens)->contains(fn ($i) => !$i['planta']->recorteValido());
    // tipos de porta presentes (para o filtro), juntando todas as plantas
    $tiposFiltro = collect($itens)->flatMap(fn ($i) => $i['markers'])
        ->groupBy(fn ($m) => (string) ($m->tipo_porta_id ?? 0))
        ->map(fn ($g, $id) => ['id' => (string) $id, 'nome' => optional($g->first()->tipoPorta)->nome ?? 'Não definido', 'cor' => optional($g->first()->tipoPorta)->cor ?: '#ef4444'])
        ->sortBy('nome')->values();
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }}</title>
    <style id="estilo-pagina">@page { size: A4 landscape; margin: 10mm; }</style>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #1e293b; background: #e2e8f0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        /* ---------- Barra de controles (só na tela) ---------- */
        .controles {
            position: sticky; top: 0; z-index: 10;
            display: flex; flex-wrap: wrap; gap: 10px 18px; align-items: center;
            padding: 10px 16px; background: #fff; border-bottom: 1px solid #cbd5e1;
            box-shadow: 0 2px 6px rgba(0,0,0,.06); font-size: 13px;
        }
        .controles label { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
        .controles select, .controles input[type=range] { font-size: 13px; }
        .controles .grupo { display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .controles .tipos { display: inline-flex; gap: 10px; flex-wrap: wrap; padding-left: 12px; border-left: 1px solid #e2e8f0; }
        .controles .acoes { margin-left: auto; display: inline-flex; gap: 8px; }
        .btn { border: 1px solid #cbd5e1; background: #f8fafc; color: #1e293b; border-radius: 6px; padding: 6px 12px; cursor: pointer; font-size: 13px; text-decoration: none; }
        .btn-primario { background: #0d6efd; border-color: #0d6efd; color: #fff; font-weight: bold; }
        .tri { display: inline-block; width: 0; height: 0; border-left: 6px solid transparent; border-right: 6px solid transparent; border-bottom: 11px solid var(--cor); }

        /* ---------- Folhas (tamanho de cada folha vem em variáveis inline: --folha-w/h, --area-h) ---------- */
        .folhas { display: flex; flex-direction: column; align-items: center; gap: 16px; padding: 20px; }
        .folha {
            width: var(--folha-w); height: var(--folha-h);
            padding: 10mm; background: #fff;
            box-shadow: 0 4px 16px rgba(0,0,0,.12);
            display: flex; flex-direction: column; gap: 4mm;
        }
        .cabecalho { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 0.6mm solid #0d6efd; padding-bottom: 2mm; }
        .cabecalho h1 { margin: 0; font-size: 15pt; color: #0d6efd; }
        .cabecalho .sub { font-size: 9pt; color: #475569; margin-top: 1mm; }
        .cabecalho .dir { text-align: right; font-size: 8pt; color: #64748b; line-height: 1.4; }
        .cabecalho .parte { font-size: 10pt; font-weight: bold; color: #1e293b; }

        .folha.tabela { height: auto; min-height: var(--folha-h); }
        .titulo-secao { font-size: 10.5pt; margin: 8px 0 4px; color: #1e293b; }
        .titulo-secao + table { margin-bottom: 6px; }
        .num-infra { display: inline-flex; align-items: center; justify-content: center; min-width: 18px; height: 18px; padding: 0 4px; border-radius: 9px; color: #fff; font-weight: bold; font-size: 8.5pt; border: 1.5px solid #fff; box-shadow: 0 0 0 1px rgba(0,0,0,.25); }
        .linha-infra { display: inline-block; width: 22px; height: 0; vertical-align: middle; margin-right: 4px; }
        .planta-box { flex: 1 1 0; min-height: 0; border: 0.3mm solid #cbd5e1; overflow: hidden; }
        .planta-box svg { display: block; width: 100%; height: 100%; }

        .legenda { display: flex; flex-wrap: wrap; gap: 2mm 6mm; font-size: 8.5pt; align-items: center; }
        .legenda .item { display: inline-flex; align-items: center; gap: 1.5mm; }
        .legenda .pin { width: 3mm; height: 3mm; }
        .mini-mapa { display: inline-flex; gap: 1.5mm; margin-left: auto; align-items: center; font-size: 7.5pt; color: #64748b; }
        .mini-mapa .grade { display: grid; gap: 0.4mm; }
        .mini-mapa .grade span { width: 4mm; height: 2.6mm; border: 0.25mm solid #94a3b8; display: inline-block; }
        .mini-mapa .grade span.on { background: #0d6efd; border-color: #0d6efd; }

        /* ---------- Tabelas ---------- */
        table { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
        th, td { border: 0.25mm solid #cbd5e1; padding: 1.2mm 2mm; text-align: left; }
        thead th { background: #f1f5f9; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
        .sala-row td { background: #e2e8f0; font-weight: bold; text-transform: uppercase; }
        .sala-row small { text-transform: none; font-weight: normal; color: #475569; }
        .num { text-align: right; white-space: nowrap; }
        tfoot td { background: #1e293b; color: #fff; font-weight: bold; }
        .badge { display: inline-flex; align-items: center; gap: 1.5mm; }

        .rodape-link { font-size: 8pt; color: #475569; }
        .rodape-link a { color: #0d6efd; }

        @media print {
            body { background: #fff; }
            .controles { display: none; }
            .folhas { padding: 0; gap: 0; display: block; }
            .folha { width: auto; height: var(--area-h); padding: 0; box-shadow: none; break-after: page; overflow: hidden; }
            .folha.tabela { height: auto; min-height: 0; overflow: visible; }
            .folha:last-child { break-after: auto; }
        }

        /* só na tela: na impressão a área útil do papel também fica abaixo de 900px */
        @media screen and (max-width: 900px) {
            .folhas { padding: 8px; align-items: stretch; }
            .folha { width: 100%; height: auto; }
            .planta-box { flex: none; }
            .planta-box svg { height: auto; }
        }
    </style>
</head>
<body>

<div class="controles">
    <div class="grupo">
        <label>Papel
            <select id="papel">
                <option value="A4">A4</option>
                <option value="A3">A3</option>
            </select>
        </label>
        @if($varias)
            <span style="color: #64748b;" title="Cada planta é dividida automaticamente para ficar legível">Divisão automática por planta</span>
        @else
            <label>Orientação
                <select id="orientacao">
                    <option value="landscape">Paisagem</option>
                    <option value="portrait">Retrato</option>
                </select>
            </label>
            <label title="A planta é dividida numa grade de folhas (com 4% de sobreposição entre vizinhas)">Dividir em
                <select id="colunas">@for($i = 1; $i <= 6; $i++)<option value="{{ $i }}">{{ $i }}</option>@endfor</select>
                colunas ×
                <select id="linhas">@for($i = 1; $i <= 6; $i++)<option value="{{ $i }}">{{ $i }}</option>@endfor</select>
                linhas
            </label>
            <button type="button" class="btn" id="btnAuto" title="Escolhe orientação e divisão para manter a planta legível com o menor número de folhas">Automático</button>
        @endif
        <span id="infoFolhas" style="color: #64748b;"></span>
        <label id="opcaoGeral"><input type="checkbox" id="mostrarGeral" checked> Folha de visão geral</label>
        <label>Tamanho das marcações
            <input type="range" id="escala" min="0.4" max="3" step="0.1" value="1">
        </label>
        <label><input type="checkbox" id="mostrarSalas" checked> Salas/Ambientes</label>
        @if($semRecorte)
            <label id="opcaoCortar" title="Para plantas sem recorte salvo: corta o espaço em branco em volta do desenho"><input type="checkbox" id="cortarBranco" checked> Cortar espaço em branco</label>
        @endif
        @if($temInfra)
            <label><input type="checkbox" id="mostrarInfra" checked> Eletrocalhas/canaletas/dutos</label>
        @endif
        <label><input type="checkbox" id="mostrarTabela" checked> Tabela de pontos</label>
    </div>
    @if($tiposFiltro->count() > 1)
        <div class="tipos" id="filtroTipos">
            @foreach($tiposFiltro as $tipo)
                <label><input type="checkbox" value="{{ $tipo['id'] }}" checked>
                    <span class="tri" style="--cor: {{ $tipo['cor'] }}"></span>{{ $tipo['nome'] }}</label>
            @endforeach
        </div>
    @endif
    <div class="acoes">
        <a class="btn" href="{{ $voltarUrl }}">&larr; Voltar</a>
        <button type="button" class="btn btn-primario" onclick="window.print()">🖨 Imprimir / Salvar PDF</button>
    </div>
</div>

<div class="folhas" id="folhas"></div>

@if($predio && empty($itens))
    <p style="text-align: center; color: #64748b;">Este prédio não tem plantas cadastradas.</p>
@endif

@isset($relatorio)
    @include('relatorios-obra.partials.capa-impressao', ['relatorio' => $relatorio, 'item' => $itens[0]])
@endisset

@foreach($itens as $idx => $item)
    @include('plantas.partials.impressao-planta', array_merge($item, ['idx' => $idx]))
@endforeach

<script>
(function () {
    const SVGNS = 'http://www.w3.org/2000/svg';
    const TIPOS_INFRA = @json(\App\Models\PlantaPercurso::TIPOS);
    const GERADO = @json(now()->format('d/m/Y H:i'));
    const NOME_PREDIO = @json($predio?->nome);
    const VARIAS = @json($varias);

    const PAPEIS = { A4: [297, 210], A3: [420, 297] }; // mm, em paisagem
    const MARGEM = 10;          // mm
    const SOBREPOSICAO = 0.04;  // cada folha repete 4% da vizinha, para não cortar marcações na emenda
    const MM_MARCACAO = 3;      // altura do texto de uma marcação com fonte 12, no papel (mm)
    // Escala mínima desejada (mm no papel por unidade do SVG). Calibrada pela planta que imprime bem
    // dividida em 3 folhas A4 (≈ 0,2 mm/unidade); com ela, a planta inteira fica legível.
    const ESCALA_MINIMA = 0.19;
    const MAX_DIVISAO = 6;

    const $ = id => document.getElementById(id);
    const folhas = $('folhas');
    const marcado = id => !!($(id) || {}).checked;

    function el(tag, attrs, pai) {
        const e = document.createElementNS(SVGNS, tag);
        for (const k in attrs) e.setAttribute(k, attrs[k]);
        if (pai) pai.appendChild(e);
        return e;
    }

    // ================= Plantas =================
    const PLANTAS = [...document.querySelectorAll('.cfg-planta')].map(s => {
        const c = JSON.parse(s.textContent);
        return { ...c, ancoras: { ponto: {}, sala: {} }, corteAuto: null, cols: 1, lins: 1, orient: 'landscape' };
    });

    // ---- Posição real dos ícones, medida com o layout da tela ----
    // Largura de referência: na tela, a planta ocupa a largura da janela (menos margens).
    const LARGURA_REF = Math.max(1000, Math.min(document.documentElement.clientWidth, 2560) - 62);
    PLANTAS.forEach(P => {
        const box = $('medicao-' + P.idx);
        if (!box) return;
        // com recorte, a planta inteira aparece ampliada na tela (a área recortada ocupa a largura)
        const larguraPlanta = P.recorte ? LARGURA_REF * 100 / P.recorte.w : LARGURA_REF;
        box.style.cssText = `position:absolute; left:-100000px; top:0; visibility:hidden; pointer-events:none;
            --escala-marcadores:${P.escala};
            width:${larguraPlanta}px; height:${larguraPlanta * P.vb[3] / P.vb[2]}px;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;`;
        const base = box.getBoundingClientRect();
        box.querySelectorAll('.marker-item').forEach(m => {
            const icone = m.querySelector('.marker-icone') || m.querySelector('svg');
            if (!icone) return;
            const r = icone.getBoundingClientRect();
            const tipo = m.classList.contains('marker-sala') ? 'sala' : 'ponto';
            P.ancoras[tipo][m.dataset.id] = {
                x: (r.left + r.width / 2 - base.left) / base.width * 100,
                y: (r.top + r.height / 2 - base.top) / base.height * 100,
            };
        });
        box.remove();
    });
    const ancora = (P, tipo, item) => P.ancoras[tipo][item.id] || { x: item.x, y: item.y };

    // Janela a imprimir (em %): recorte salvo, corte automático do espaço em branco, ou planta inteira
    function janela(P) {
        if (P.recorte) return P.recorte;
        return marcado('cortarBranco') ? P.corteAuto : null;
    }

    // Área a imprimir em unidades do SVG
    function areaImpressao(P) {
        const [minX, minY, w, h] = P.vb;
        const J = janela(P);
        return {
            x: J ? minX + J.x / 100 * w : minX,
            y: J ? minY + J.y / 100 * h : minY,
            w: J ? J.w / 100 * w : w,
            h: J ? J.h / 100 * h : h,
        };
    }

    // Retângulo (em unidades do SVG) da folha [col, lin] numa grade cols × lins, com sobreposição
    function retanguloFolha(P, col, lin, cols, lins) {
        const A = areaImpressao(P);
        const cw = A.w / cols, ch = A.h / lins;
        const ex = cols > 1 ? cw * SOBREPOSICAO : 0, ey = lins > 1 ? ch * SOBREPOSICAO : 0;
        const x0 = Math.max(A.x, A.x + col * cw - ex), x1 = Math.min(A.x + A.w, A.x + (col + 1) * cw + ex);
        const y0 = Math.max(A.y, A.y + lin * ch - ey), y1 = Math.min(A.y + A.h, A.y + (lin + 1) * ch + ey);
        return { x0, y0, x1, y1, w: x1 - x0, h: y1 - y0 };
    }

    function tamanhoFolha(orient) {
        let [fw, fh] = PAPEIS[$('papel').value];
        if (orient === 'portrait') [fw, fh] = [fh, fw];
        return { fw, fh };
    }

    // Área útil da folha para a planta (mm): papel - margens - cabeçalho - legenda
    function areaUtilMm(orient) {
        const { fw, fh } = tamanhoFolha(orient);
        return { w: fw - 2 * MARGEM, h: fh - 2 * MARGEM - 32 };
    }

    // Ponto na metade do comprimento de uma polilinha [[x,y],...]
    function meioDoCaminho(pts) {
        if (pts.length < 2) return null;
        const seg = [];
        let total = 0;
        for (let i = 1; i < pts.length; i++) {
            const d = Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]);
            seg.push(d);
            total += d;
        }
        let resto = total / 2;
        for (let i = 0; i < seg.length; i++) {
            if (resto <= seg[i] || i === seg.length - 1) {
                const f = seg[i] ? Math.min(1, resto / seg[i]) : 0;
                return [pts[i][0] + (pts[i + 1][0] - pts[i][0]) * f, pts[i][1] + (pts[i + 1][1] - pts[i][1]) * f];
            }
            resto -= seg[i];
        }
        return null;
    }

    function tiposVisiveis() {
        const box = $('filtroTipos');
        if (!box) return null; // um único tipo: sem filtro
        return new Set([...box.querySelectorAll('input:checked')].map(i => i.value));
    }

    // ================= Desenho de um pedaço da planta =================
    function desenharParte(P, R, orient, opcoes = {}) {
        const [minX, minY, w, h] = P.vb;
        const { x0, x1, y0, y1 } = R;
        const escala = Number($('escala').value);
        const filtro = tiposVisiveis();

        const svg = el('svg', { viewBox: `${x0} ${y0} ${R.w} ${R.h}`, preserveAspectRatio: 'xMidYMid meet' });
        el('image', { href: P.urlImagem, x: minX, y: minY, width: w, height: h, preserveAspectRatio: 'none' }, svg);

        // Marcações com o mesmo tamanho físico em qualquer papel/divisão (~3 mm para fonte 12)
        const util = areaUtilMm(orient);
        const mmPorUnidade = Math.min(util.w / R.w, util.h / R.h);
        const unidade = (MM_MARCACAO / mmPorUnidade) * escala * P.escala * (opcoes.fatorMarcacao || 1);
        const dentro = (cx, cy, folga) => cx >= x0 - folga && cx <= x1 + folga && cy >= y0 - folga && cy <= y1 + folga;

        // Camada de infraestrutura (por baixo das marcações)
        if (marcado('mostrarInfra')) {
            P.percursos.forEach(p => {
                const t = TIPOS_INFRA[p.tipo] || TIPOS_INFRA.canaleta;
                const pts = p.pontos.map(q => `${minX + q[0] / 100 * w},${minY + q[1] / 100 * h}`).join(' ');
                const largura = unidade * t.largura * 0.06;
                const base = { points: pts, fill: 'none', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' };
                el('polyline', { ...base, stroke: 'rgba(0,0,0,.35)', 'stroke-width': largura * 1.35 }, svg);
                const fio = el('polyline', { ...base, stroke: t.cor, 'stroke-width': largura }, svg);
                if (t.traco) fio.setAttribute('stroke-dasharray', t.traco.split(' ').map(n => n * largura * 0.45).join(' '));
            });
            // Número de cada percurso no meio do caminho (mesma numeração da tabela)
            P.percursos.forEach((p, idx) => {
                const t = TIPOS_INFRA[p.tipo] || TIPOS_INFRA.canaleta;
                const pts = p.pontos.map(q => [minX + q[0] / 100 * w, minY + q[1] / 100 * h]);
                const m = meioDoCaminho(pts);
                if (!m || !dentro(m[0], m[1], 0)) return;
                const r = unidade * 0.75;
                const g = el('g', { transform: `translate(${m[0]},${m[1]})` }, svg);
                el('circle', { r, fill: t.cor, stroke: '#fff', 'stroke-width': r * 0.22 }, g);
                const n = el('text', {
                    y: r * 0.36, 'text-anchor': 'middle', 'font-size': r * (idx + 1 >= 10 ? 0.95 : 1.15),
                    'font-family': 'Arial, sans-serif', 'font-weight': 'bold', fill: '#fff',
                }, g);
                n.textContent = idx + 1;
            });
        }

        if (marcado('mostrarSalas')) {
            P.salas.forEach(s => {
                const a = ancora(P, 'sala', s);
                const cx = minX + a.x / 100 * w, cy = minY + a.y / 100 * h;
                if (!dentro(cx, cy, unidade * 10)) return;
                const f = unidade * (s.fs / 12) * 1.15;
                const g = el('g', { transform: `translate(${cx},${cy})` }, svg);
                if (s.fora) g.setAttribute('opacity', '0.4'); // relatório de obra: sala fora da obra (só orientação)
                el('path', {
                    d: 'M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z',
                    transform: `translate(${-f * 0.5},${-f * 0.5}) scale(${f / 24})`,
                    fill: '#2563eb', stroke: '#fff', 'stroke-width': 2,
                }, g);
                if (opcoes.semRotulos) return;
                // legenda no lado escolhido (como na tela)
                let ax = f * 0.6, ay = f * 0.35, anchor = 'start';
                if (s.pos === 'livre') {
                    ax = s.dx * f; ay = s.dy * f; anchor = 'middle';
                    el('line', {
                        x1: 0, y1: 0, x2: ax, y2: ay, stroke: '#334155',
                        'stroke-width': f * 0.07, 'stroke-dasharray': `${f * 0.25} ${f * 0.17}`,
                    }, g).parentNode.insertBefore(g.lastChild, g.firstChild);
                    ay += f * 0.35;
                } else if (s.pos === 'left') { ax = -f * 0.6; anchor = 'end'; }
                else if (s.pos === 'top') { ax = 0; ay = -f * 0.65; anchor = 'middle'; }
                else if (s.pos === 'bottom') { ax = 0; ay = f * 1.35; anchor = 'middle'; }
                const t = el('text', {
                    x: ax, y: ay, 'text-anchor': anchor, 'font-size': f, 'font-family': 'Arial, sans-serif',
                    'font-weight': 'bold', fill: '#1d4ed8', stroke: '#fff', 'stroke-width': f * 0.22,
                    'paint-order': 'stroke', 'stroke-linejoin': 'round',
                }, g);
                t.textContent = s.nome;
            });
        }

        P.pontos.forEach(p => {
            if (filtro && !filtro.has(p.tipo)) return;
            const a = ancora(P, 'ponto', p);
            const cx = minX + a.x / 100 * w, cy = minY + a.y / 100 * h;
            if (!dentro(cx, cy, unidade * 10)) return;
            const f = unidade * (p.fs / 12);
            const s = f * 0.62; // "raio" do triângulo
            const g = el('g', { transform: `translate(${cx},${cy})` }, svg);
            el('polygon', {
                points: `0,${-s} ${-s * 0.9},${s * 0.75} ${s * 0.9},${s * 0.75}`,
                fill: p.cor, stroke: '#fff', 'stroke-width': f * 0.12, 'stroke-linejoin': 'round',
            }, g);
            if (opcoes.semRotulos) return;

            let ax = s + f * 0.2, ay = f * 0.35, anchor = 'start';
            if (p.pos === 'livre') {
                // rótulo solto, ligado ao ícone por uma linha guia
                ax = p.dx * f; ay = p.dy * f; anchor = 'middle';
                el('line', {
                    x1: 0, y1: 0, x2: ax, y2: ay, stroke: '#334155',
                    'stroke-width': f * 0.07, 'stroke-dasharray': `${f * 0.25} ${f * 0.17}`,
                }, g).parentNode.insertBefore(g.lastChild, g.firstChild);
                ay += f * 0.35; // centraliza o texto verticalmente no ponto do rótulo
            } else if (p.pos === 'left') { ax = -(s + f * 0.2); anchor = 'end'; }
            else if (p.pos === 'top') { ax = 0; ay = -(s + f * 0.25); anchor = 'middle'; }
            else if (p.pos === 'bottom') { ax = 0; ay = s + f * 1.05; anchor = 'middle'; }

            const t = el('text', {
                x: ax, y: ay, 'text-anchor': anchor, 'font-size': f, 'font-family': 'Arial, sans-serif',
                'font-weight': 'bold', fill: '#0f172a', stroke: '#fff', 'stroke-width': f * 0.22,
                'paint-order': 'stroke', 'stroke-linejoin': 'round',
            }, g);
            t.textContent = p.nome;
        });

        if (opcoes.grade) desenharGrade(P, svg, opcoes.grade.cols, opcoes.grade.lins);
        if (P.escalaM) barraDeEscala(P, svg, R, unidade);

        return svg;
    }

    // Barra de escala (metros) no canto inferior esquerdo, com ~1/6 da largura da folha
    function barraDeEscala(P, svg, R, unidade) {
        const alvoM = R.w * P.escalaM / 6;
        const passos = [0.5, 1, 2, 5, 10, 20, 25, 50, 100, 200, 500];
        const m = passos.reduce((a, b) => Math.abs(b - alvoM) < Math.abs(a - alvoM) ? b : a);
        const comp = m / P.escalaM;                     // em unidades do desenho
        const x = R.x0 + R.w * 0.03, y = R.y1 - R.h * 0.04, alt = unidade * 0.35;
        const g = el('g', {}, svg);
        el('rect', { x: x - unidade * 0.4, y: y - unidade * 1.6, width: comp + unidade * 0.8, height: unidade * 2.3, fill: 'rgba(255,255,255,.85)' }, g);
        el('rect', { x, y: y - alt, width: comp / 2, height: alt, fill: '#0f172a' }, g);
        el('rect', { x: x + comp / 2, y: y - alt, width: comp / 2, height: alt, fill: '#fff', stroke: '#0f172a', 'stroke-width': alt * 0.15 }, g);
        const t = el('text', { x: x + comp / 2, y: y - alt * 1.6, 'text-anchor': 'middle', 'font-size': unidade * 0.8, 'font-family': 'Arial, sans-serif', 'font-weight': 'bold', fill: '#0f172a' }, g);
        t.textContent = `${String(m).replace('.', ',')} m`;
    }

    const nomeFolha = (col, lin) => String.fromCharCode(65 + col) + (lin + 1); // A1, B1, ..., A2...

    // Grade com o nome de cada folha, para a folha de visão geral
    function desenharGrade(P, svg, cols, lins) {
        const A = areaImpressao(P);
        const espessura = Math.max(A.w, A.h) * 0.0012;
        for (let lin = 0; lin < lins; lin++) {
            for (let col = 0; col < cols; col++) {
                const x = A.x + col * A.w / cols, y = A.y + lin * A.h / lins;
                el('rect', { x, y, width: A.w / cols, height: A.h / lins, fill: 'rgba(13,110,253,.04)', stroke: '#0d6efd', 'stroke-width': espessura, 'stroke-dasharray': `${espessura * 6} ${espessura * 4}` }, svg);
                const f = Math.min(A.w / cols, A.h / lins) * 0.16;
                const t = el('text', {
                    x: x + A.w / cols / 2, y: y + A.h / lins / 2 + f * 0.35, 'text-anchor': 'middle',
                    'font-size': f, 'font-family': 'Arial, sans-serif', 'font-weight': 'bold',
                    fill: 'rgba(13,110,253,.55)', stroke: '#fff', 'stroke-width': f * 0.08, 'paint-order': 'stroke',
                }, svg);
                t.textContent = nomeFolha(col, lin);
            }
        }
    }

    function legenda(P, folha) {
        const filtro = tiposVisiveis();
        const div = document.createElement('div');
        div.className = 'legenda';
        P.tipos.forEach(t => {
            if (filtro && !filtro.has(t.id)) return;
            const s = document.createElement('span');
            s.className = 'item';
            s.innerHTML = '<span class="tri"></span>';
            s.firstChild.style.setProperty('--cor', t.cor);
            s.append(`${t.nome} (${t.qtde})`);
            div.appendChild(s);
        });
        if (marcado('mostrarInfra')) {
            [...new Set(P.percursos.map(p => p.tipo))].forEach(tipo => {
                const t = TIPOS_INFRA[tipo] || TIPOS_INFRA.canaleta;
                const s = document.createElement('span');
                s.className = 'item';
                const linha = document.createElement('span');
                linha.style.cssText = `display:inline-block;width:22px;height:0;border-top:${Math.max(2, t.largura)}px ${t.traco ? 'dashed' : 'solid'} ${t.cor};vertical-align:middle;margin-right:4px;`;
                s.append(linha, t.nome);
                div.appendChild(s);
            });
        }
        if (marcado('mostrarSalas') && P.salas.length) {
            const s = document.createElement('span');
            s.className = 'item';
            s.innerHTML = '<svg class="pin" viewBox="0 0 24 24"><path fill="#2563eb" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/></svg>';
            s.append('Sala/Ambiente');
            div.appendChild(s);
        }
        if (folha && folha.cols * folha.lins > 1) {
            const m = document.createElement('span');
            m.className = 'mini-mapa';
            m.append(`Folha ${nomeFolha(folha.col, folha.lin)}`);
            const grade = document.createElement('span');
            grade.className = 'grade';
            grade.style.gridTemplateColumns = `repeat(${folha.cols}, auto)`;
            for (let lin = 0; lin < folha.lins; lin++) {
                for (let col = 0; col < folha.cols; col++) {
                    const b = document.createElement('span');
                    if (col === folha.col && lin === folha.lin) b.className = 'on';
                    grade.appendChild(b);
                }
            }
            m.appendChild(grade);
            div.appendChild(m);
        }
        return div;
    }

    function cabecalho(titulo, predio, rotulo) {
        const div = document.createElement('div');
        div.className = 'cabecalho';
        const esq = document.createElement('div');
        const h1 = document.createElement('h1'); h1.textContent = titulo;
        const sub = document.createElement('div'); sub.className = 'sub'; sub.textContent = 'Prédio: ' + predio;
        esq.append(h1, sub);
        const dir = document.createElement('div');
        dir.className = 'dir';
        if (rotulo) {
            const p = document.createElement('div'); p.className = 'parte';
            p.textContent = rotulo;
            dir.appendChild(p);
        }
        dir.append('Gerado em ' + GERADO);
        div.append(esq, dir);
        return div;
    }

    function atualizarTabela(tab, filtro) {
        let total = 0, cabo = 0;
        let salaAtual = null, salaTemPonto = false;
        const fecharSala = () => { if (salaAtual) salaAtual.style.display = salaTemPonto ? '' : 'none'; };
        tab.querySelectorAll('tbody tr').forEach(tr => {
            if (tr.hasAttribute('data-sala')) { fecharSala(); salaAtual = tr; salaTemPonto = false; return; }
            if (!tr.hasAttribute('data-tipo')) return;
            const ok = !filtro || filtro.has(tr.dataset.tipo);
            tr.style.display = ok ? '' : 'none';
            if (ok) { total++; cabo += parseFloat(tr.dataset.tamanho) || 0; salaTemPonto = true; }
        });
        fecharSala();
        const tp = tab.querySelector('.totalPontos'), tc = tab.querySelector('.totalCabo');
        if (tp) tp.textContent = total;
        if (tc) tc.textContent = cabo.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' m';
    }

    // ================= Divisão automática =================
    function escalaDe(P, cols, lins, orient) {
        const A = areaImpressao(P), u = areaUtilMm(orient);
        const tw = A.w / cols * (cols > 1 ? 1 + 2 * SOBREPOSICAO : 1);
        const th = A.h / lins * (lins > 1 ? 1 + 2 * SOBREPOSICAO : 1);
        return Math.min(u.w / tw, u.h / th);
    }
    function escalaTexto(P) {
        const e = escalaDe(P, P.cols, P.lins, P.orient) / ESCALA_MINIMA;
        return e >= 0.95 ? 'boa leitura' : `${Math.round(e * 100)}% do ideal (detalhes pequenos)`;
    }

    // Menor número de folhas que atinge a escala mínima, testando as duas orientações
    function sugerirDivisao(P) {
        let melhor = null;
        ['landscape', 'portrait'].forEach(orient => {
            for (let cols = 1; cols <= MAX_DIVISAO; cols++) {
                for (let lins = 1; lins <= MAX_DIVISAO; lins++) {
                    const e = escalaDe(P, cols, lins, orient), n = cols * lins;
                    const ok = e >= ESCALA_MINIMA;
                    if (!melhor
                        || (ok && !melhor.ok)
                        || (ok && melhor.ok && (n < melhor.n || (n === melhor.n && e > melhor.e)))
                        || (!ok && !melhor.ok && e > melhor.e)) {
                        melhor = { orient, cols, lins, n, e, ok };
                    }
                }
            }
        });
        P.orient = melhor.orient;
        P.cols = melhor.cols;
        P.lins = melhor.lins;
    }

    // Uma planta só: a divisão pode ser ajustada à mão
    let modoAuto = true;
    function lerControlesManuais() {
        if (VARIAS || !PLANTAS[0]) return;
        PLANTAS[0].orient = $('orientacao').value;
        PLANTAS[0].cols = Number($('colunas').value);
        PLANTAS[0].lins = Number($('linhas').value);
    }
    function mostrarControlesManuais() {
        if (VARIAS || !PLANTAS[0]) return;
        $('orientacao').value = PLANTAS[0].orient;
        $('colunas').value = PLANTAS[0].cols;
        $('linhas').value = PLANTAS[0].lins;
        $('btnAuto').classList.toggle('btn-primario', modoAuto);
    }
    function sugerirTodas() {
        if (!modoAuto) return;
        PLANTAS.forEach(sugerirDivisao);
        mostrarControlesManuais();
    }

    // ================= Montagem das folhas =================
    function render() {
        const papel = $('papel').value;
        const filtro = tiposVisiveis();
        const paginas = []; // regras @page nomeadas (cada planta pode ter orientação própria)
        folhas.innerHTML = '';

        const novaFolha = (orient, classe = '') => {
            const { fw, fh } = tamanhoFolha(orient);
            const nome = `${papel}-${orient}`;
            if (!paginas.includes(nome)) paginas.push(nome);
            const folha = document.createElement('div');
            folha.className = 'folha' + (classe ? ' ' + classe : '');
            folha.style.setProperty('--folha-w', fw + 'mm');
            folha.style.setProperty('--folha-h', fh + 'mm');
            folha.style.setProperty('--area-h', (fh - 2 * MARGEM - 1) + 'mm');
            folha.style.page = nome;
            folhas.appendChild(folha);
            return folha;
        };
        // Relatório de obra: folha de rosto com a descrição e o resumo
        if ($('tpl-capa')) {
            const f = $('tpl-capa').content.cloneNode(true).querySelector('.folha');
            novaFolha('portrait', 'tabela').replaceChildren(...f.childNodes);
        }
        const folhaPlanta = (P, orient, rotulo, R, opcoes, infoFolha) => {
            const folha = novaFolha(orient);
            const box = document.createElement('div');
            box.className = 'planta-box';
            box.appendChild(desenharParte(P, R, orient, opcoes));
            folha.append(cabecalho(P.titulo, P.predio, rotulo), box, legenda(P, infoFolha));
        };

        // Índice (impressão do prédio inteiro)
        if (VARIAS && PLANTAS.length) {
            const folha = novaFolha('portrait', 'tabela');
            folha.append(cabecalho('Plantas do prédio', NOME_PREDIO || PLANTAS[0].predio, `${PLANTAS.length} planta(s)`));
            const t = document.createElement('table');
            t.innerHTML = '<thead><tr><th style="width:12mm">#</th><th>Planta</th><th class="num">Folhas da planta</th><th class="num">Pontos</th></tr></thead><tbody></tbody>';
            PLANTAS.forEach((P, i) => {
                const tr = document.createElement('tr');
                [i + 1, P.titulo, `${P.cols} × ${P.lins} = ${P.cols * P.lins}`, P.pontos.length].forEach((v, k) => {
                    const td = document.createElement('td');
                    if (k >= 2) td.className = 'num';
                    td.textContent = v;
                    tr.appendChild(td);
                });
                t.tBodies[0].appendChild(tr);
            });
            folha.appendChild(t);
        }

        let totalFolhasPlanta = 0;
        PLANTAS.forEach(P => {
            const { cols, lins, orient } = P;
            const total = cols * lins;
            const A = areaImpressao(P);

            // Visão geral com a grade (só quando a planta foi dividida), na orientação que melhor cabe a planta
            if (total > 1 && marcado('mostrarGeral')) {
                folhaPlanta(P, A.w >= A.h ? 'landscape' : 'portrait', 'Visão geral — ' + total + ' folhas',
                    { x0: A.x, y0: A.y, x1: A.x + A.w, y1: A.y + A.h, w: A.w, h: A.h },
                    { semRotulos: true, fatorMarcacao: 0.8, grade: { cols, lins } });
            }
            let n = 0;
            for (let lin = 0; lin < lins; lin++) {
                for (let col = 0; col < cols; col++) {
                    n++;
                    const rotulo = total > 1 ? `Folha ${nomeFolha(col, lin)} (${n} de ${total})` : '';
                    folhaPlanta(P, orient, rotulo, retanguloFolha(P, col, lin, cols, lins), {}, { col, lin, cols, lins });
                }
            }
            totalFolhasPlanta += total;

            // Tabelas (pontos e infraestrutura) desta planta
            const comInfra = marcado('mostrarInfra') && P.percursos.length;
            const comTabela = marcado('mostrarTabela') && (P.temPontos || !VARIAS);
            const anexar = (tplId) => {
                const f = $(tplId).content.cloneNode(true).querySelector('.folha');
                const nova = novaFolha(orient, 'tabela');
                nova.replaceChildren(...f.childNodes);
                return nova;
            };
            if (comInfra && !comTabela) anexar('tpl-infra-' + P.idx);
            if (comTabela) {
                const folhaPontos = anexar('tpl-tabela-' + P.idx);
                if (comInfra) {
                    // infraestrutura no topo da mesma folha da tabela de pontos (economiza papel)
                    const infra = $('tpl-infra-' + P.idx).content.cloneNode(true).querySelector('.folha');
                    const titulo = document.createElement('h2');
                    titulo.className = 'titulo-secao';
                    titulo.textContent = 'Infraestrutura — eletrocalhas, canaletas e dutos';
                    const tituloPontos = document.createElement('h2');
                    tituloPontos.className = 'titulo-secao';
                    tituloPontos.textContent = 'Pontos de rede';
                    const cab = folhaPontos.querySelector('.cabecalho');
                    cab.querySelector('h1').textContent = `${P.titulo} — Infraestrutura e pontos`;
                    cab.after(titulo, infra.querySelector('table'), tituloPontos);
                }
                atualizarTabela(folhaPontos, filtro);
            }
        });

        // Regras @page: uma por combinação papel/orientação usada
        $('estilo-pagina').textContent = paginas.map(nome => {
            const [p, o] = nome.split('-');
            return `@page ${nome} { size: ${p} ${o}; margin: ${MARGEM}mm; }`;
        }).join('\n') + `\n@page { size: ${papel} portrait; margin: ${MARGEM}mm; }`;

        const algumaDividida = PLANTAS.some(P => P.cols * P.lins > 1);
        $('opcaoGeral').style.display = algumaDividida ? '' : 'none';
        $('infoFolhas').textContent = VARIAS
            ? `${totalFolhasPlanta} folha(s) de planta no total`
            : (PLANTAS[0] ? `${totalFolhasPlanta} folha(s) de planta · escala ≈ ${escalaTexto(PLANTAS[0])}` : '');
    }

    // ================= Eventos =================
    ['escala', 'mostrarSalas', 'mostrarTabela', 'mostrarInfra', 'mostrarGeral'].filter(id => $(id)).forEach(id =>
        $(id).addEventListener('input', render));
    const filtroBox = $('filtroTipos');
    if (filtroBox) filtroBox.addEventListener('change', render);
    $('papel').addEventListener('input', () => { sugerirTodas(); render(); });
    if ($('cortarBranco')) $('cortarBranco').addEventListener('change', () => { sugerirTodas(); render(); });
    if (!VARIAS) {
        // mexer na divisão/orientação desliga o automático
        ['colunas', 'linhas', 'orientacao'].forEach(id => $(id).addEventListener('input', () => {
            modoAuto = false;
            lerControlesManuais();
            mostrarControlesManuais();
            render();
        }));
        $('btnAuto').addEventListener('click', () => { modoAuto = true; sugerirTodas(); render(); });
    }

    // ================= Corte automático do espaço em branco =================
    function calcularCorteAuto(P) {
        return new Promise(resolve => {
            const img = new Image();
            img.onload = () => {
                try {
                    const W = 1400, H = Math.max(1, Math.round(W * P.vb[3] / P.vb[2]));
                    const c = document.createElement('canvas');
                    c.width = W; c.height = H;
                    const ctx = c.getContext('2d', { willReadFrequently: true });
                    ctx.fillStyle = '#fff';
                    ctx.fillRect(0, 0, W, H);
                    ctx.drawImage(img, 0, 0, W, H);
                    const d = ctx.getImageData(0, 0, W, H).data;
                    let x0 = W, y0 = H, x1 = -1, y1 = -1;
                    for (let y = 0; y < H; y++) {
                        for (let x = 0; x < W; x++) {
                            const i = (y * W + x) * 4;
                            if (d[i] < 235 || d[i + 1] < 235 || d[i + 2] < 235) {
                                if (x < x0) x0 = x; if (x > x1) x1 = x;
                                if (y < y0) y0 = y; if (y > y1) y1 = y;
                            }
                        }
                    }
                    if (x1 < 0) return resolve(null);
                    let b = { x0: x0 / W * 100, y0: y0 / H * 100, x1: (x1 + 1) / W * 100, y1: (y1 + 1) / H * 100 };
                    // inclui as marcações (pontos, salas e percursos) que estiverem fora do desenho
                    const incluir = (x, y) => { b.x0 = Math.min(b.x0, x); b.x1 = Math.max(b.x1, x); b.y0 = Math.min(b.y0, y); b.y1 = Math.max(b.y1, y); };
                    P.pontos.forEach(p => incluir(p.x, p.y));
                    P.salas.forEach(p => incluir(p.x, p.y));
                    P.percursos.forEach(p => p.pontos.forEach(q => incluir(q[0], q[1])));
                    // folga de 3% para os nomes das marcações não ficarem cortados
                    const fx = (b.x1 - b.x0) * 0.03 + 0.5, fy = (b.y1 - b.y0) * 0.03 + 0.5;
                    const r = {
                        x: Math.max(0, b.x0 - fx), y: Math.max(0, b.y0 - fy),
                        w: Math.min(100, b.x1 + fx) - Math.max(0, b.x0 - fx),
                        h: Math.min(100, b.y1 + fy) - Math.max(0, b.y0 - fy),
                    };
                    // só vale a pena se cortar algo relevante
                    resolve(r.w * r.h < 9000 ? r : null);
                } catch (e) { resolve(null); }
            };
            img.onerror = () => resolve(null);
            img.src = P.urlImagem;
        });
    }

    (async () => {
        await Promise.all(PLANTAS.filter(P => !P.recorte).map(async P => { P.corteAuto = await calcularCorteAuto(P); }));
        if ($('opcaoCortar') && !PLANTAS.some(P => P.corteAuto)) $('opcaoCortar').style.display = 'none';
        sugerirTodas();
        render();
    })();
})();
</script>
</body>
</html>
