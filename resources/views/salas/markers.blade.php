@extends('main')

@section('content')
<script src="https://unpkg.com/@panzoom/panzoom@4.5.1/dist/panzoom.min.js"></script>
<meta name="csrf-token" content="{{ csrf_token() }}">

@php
    // fonte mais usada nas salas desta planta (valor inicial do campo "fonte de todas")
    $fonteComum = (int) ($salasMarkerd->countBy(fn ($s) => (int) ($s->fontsize ?: 12))->sortDesc()->keys()->first() ?? 12);
@endphp

<style>
    .sm-toolbar { display: flex; flex-wrap: wrap; gap: 8px 14px; align-items: center; margin: 10px 0; font-size: 13px; }
    .sm-toolbar .grupo { display: inline-flex; gap: 5px; align-items: center; background: #f8fafc; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 6px; }
    .sm-toolbar button { padding: 3px 10px; cursor: pointer; border: 1px solid #94a3b8; background: #fff; border-radius: 4px; font-size: 13px; }
    .sm-ajuda { font-size: 11px; color: #64748b; }
    #viewport { position: relative; width: 100%; height: 80vh; overflow: hidden; border: 1px solid #ccc; background-color: #f8fafc; border-radius: 6px; }
    #popoverForm label { display: block; font-size: 11px; margin-bottom: 2px; }
    #popoverForm input, #popoverForm select { width: 100%; padding: 5px; box-sizing: border-box; font-size: 12px; }
    .sm-page .marker-sala.is-selecionado .marker-icone { filter: drop-shadow(0 0 2px #0d6efd) drop-shadow(0 0 4px #0d6efd); }
    .sm-page .marker-sala.pos-livre .marker-label { pointer-events: auto !important; cursor: move; }
    .sm-toast { position: fixed; right: 20px; bottom: 20px; z-index: 2000; padding: 9px 14px; border-radius: 6px; color: #fff; font-size: 13px; box-shadow: 0 4px 12px rgba(0,0,0,.2); opacity: 0; transform: translateY(8px); transition: opacity .2s, transform .2s; pointer-events: none; }
    .sm-toast.show { opacity: 1; transform: none; }
    .sm-toast.ok { background: #198754; } .sm-toast.err { background: #dc3545; } .sm-toast.info { background: #334155; }
</style>

<div class="sm-page" data-foco-alvo>
<div class="sm-toolbar">
    <a href="{{ route('plantas.index', ['predio' => $planta->predio_id]) }}" style="text-decoration: none; color: #000; background-color: #f0f0f0; padding: 5px 12px; border-radius: 4px;">&larr; Voltar</a>
    @include('partials.tela-cheia')

    <div class="grupo">
        <button type="button" id="btnZoomIn" title="Aproximar">+</button>
        <button type="button" id="btnZoomOut" title="Afastar">−</button>
        <button type="button" id="btnZoomReset">Redefinir zoom</button>
    </div>

    <div class="grupo" title="Muda a fonte de TODAS as salas/ambientes desta planta de uma vez (cada uma ainda pode ter a sua)">
        <label for="fonteGlobal" style="margin: 0;">Fonte de todas as salas</label>
        <input type="number" id="fonteGlobal" min="2" max="50" value="{{ $fonteComum }}" style="width: 56px; padding: 2px 4px;">
        <span>px</span>
        <button type="button" id="btnFonteGlobal">Aplicar</button>
    </div>

    <div class="grupo">
        <button type="button" id="btnTravar" title="Travado: as marcações não saem do lugar ao arrastar a planta ou dar zoom. Destrave para mover."></button>
    </div>

    <span class="sm-ajuda">Clique na planta para marcar uma sala/ambiente · clique numa marcação para editar · destrave para arrastar</span>
</div>

<div id="viewport" data-foco-altura>
    <div id="panzoom-target" style="position: relative; width: 100%; transform-origin: 0 0; cursor: grab;">
        <img id="svg-image" src="{{ route('plantas.show', ['predio' => $planta->predio_id, 'planta' => $planta]) }}" style="width: 100%; height: auto; display: block; user-select: none;" draggable="false" alt="Planta Baixa">
        @include('salas.partials.markers', ['salas' => $salasMarkerd])
    </div>

    <div id="popoverForm" style="display: none; position: absolute; background: #fff; border: 1px solid #000; padding: 12px; z-index: 1000; width: 280px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border-radius: 6px;">
        <strong id="formTitle" style="display: block; font-size: 13px; margin-bottom: 8px;">Selecione a Sala/Ambiente:</strong>

        <form action="" method="POST" id="mainForm">
            @csrf
            @method('PUT')
            <input type="hidden" name="x" id="inputX">
            <input type="hidden" name="y" id="inputY">
            <input type="hidden" name="label_dx" id="inputDx">
            <input type="hidden" name="label_dy" id="inputDy">
            <input type="hidden" name="planta_id" value="{{ $planta->id }}">

            <div id="groupSalaSelect" style="margin-bottom: 8px;">
                <label for="sala_select">Sala/Ambiente:</label>
                <select name="sala_select" id="sala_select">
                    <option value="" data-descricao="">-- Selecione a Sala/Ambiente --</option>
                    <option value="__nova__" data-descricao="" style="font-weight: bold;">+ Nova sala/ambiente…</option>
                    @foreach($salasNotMarkerd as $sala)
                        <option value="{{ $sala->id }}" data-descricao="{{ $sala->descricao }}">{{ $sala->nome }}</option>
                    @endforeach
                </select>
            </div>

            <div id="groupNovaSala" style="display: none; margin-bottom: 8px;">
                <label for="inputNomeNova">Nome/Número da nova sala/ambiente *</label>
                <input type="text" name="nome" id="inputNomeNova" maxlength="255" placeholder="Ex: 101, Corredor B, Saguão">
            </div>

            <div style="margin-bottom: 8px;">
                <label for="inputDescricao">Descrição:</label>
                <input type="text" name="descricao" id="inputDescricao" placeholder="Ex: Laboratório de Informática">
            </div>

            <div style="margin-bottom: 8px;">
                <label for="inputFontsize">Tamanho da fonte (px):</label>
                <input type="number" name="fontsize" id="inputFontsize" value="{{ $fonteComum }}" min="2" max="50" required>
            </div>

            <div style="margin-bottom: 12px;">
                <label for="label_position">Posição da legenda:</label>
                <select name="label_position" id="label_position">
                    <option value="right">Direita</option>
                    <option value="left">Esquerda</option>
                    <option value="top">Acima</option>
                    <option value="bottom">Abaixo</option>
                    <option value="livre">Livre, com linha guia (arraste o texto)</option>
                </select>
            </div>

            <div style="display: flex; align-items: center; gap: 5px;">
                <button type="submit" form="deleteForm" id="btnRemover" onclick="return confirm('Remover a marcação desta sala/ambiente da planta baixa?');" style="display: none; cursor: pointer; padding: 5px 10px; font-size: 12px; background: #fff; color: #dc3545; border: 1px solid #dc3545; border-radius: 3px;">Remover marcação</button>
                <span style="flex: 1;"></span>
                <button type="button" onclick="closeForm()" style="cursor: pointer; padding: 5px 10px; font-size: 12px;">Cancelar</button>
                <button type="submit" id="btnSalvar" style="cursor: pointer; padding: 5px 10px; font-size: 12px; background: #0d6efd; color: #fff; border: none; border-radius: 3px;">Salvar</button>
            </div>
        </form>

        <form id="deleteForm" action="" method="POST" style="display: none;">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>
</div>

<div class="sm-toast" id="smToast"></div>

@include('plantas.partials.trava-marcacoes-js')
@include('plantas.partials.ancorar-marcacoes-js')
<script>
    const PLANTA_ID = @json($planta->id);
    const URL_MARK = @json(route('salas.mark', ['sala' => '__SALA__', 'planta' => $planta]));
    const URL_UNMARK = @json(route('salas.unmark', ['sala' => '__SALA__']));
    const URL_CRIAR_E_MARCAR = @json(route('salas.criar-e-marcar', ['planta' => $planta]));
    const URL_FONTE = @json(route('plantas.fonte-marcacoes', ['planta' => $planta]));
    const URL_ANCORAR = @json(route('plantas.ancorar-marcacoes', ['planta' => $planta]));
    const CHAVE_ZOOM = 'sm-zoom-' + PLANTA_ID;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const $ = id => document.getElementById(id);
    const viewport = $('viewport'), panzoomTarget = $('panzoom-target'), svgImage = $('svg-image');
    const popoverForm = $('popoverForm'), mainForm = $('mainForm'), deleteForm = $('deleteForm');
    const salaSelect = $('sala_select'), groupSalaSelect = $('groupSalaSelect'), groupNovaSala = $('groupNovaSala');
    const inputNomeNova = $('inputNomeNova'), inputDescricao = $('inputDescricao'), inputFontsize = $('inputFontsize');
    const inputX = $('inputX'), inputY = $('inputY'), inputDx = $('inputDx'), inputDy = $('inputDy'), posSel = $('label_position');
    const methodInput = mainForm.querySelector('input[name="_method"]');

    let panzoom, justDragged = false, contexto = null, selecionado = null;

    function toast(msg, tipo) {
        const t = $('smToast');
        t.textContent = msg;
        t.className = 'sm-toast show ' + (tipo || 'ok');
        clearTimeout(toast._t);
        toast._t = setTimeout(() => t.classList.remove('show'), 2400);
    }
    async function mensagemErro(r, padrao) {
        const j = await r.json().catch(() => ({}));
        if (j.errors) return Object.values(j.errors).flat().join(' ');
        return j.message || `${padrao} (erro ${r.status})`;
    }
    function telaParaPct(cx, cy) {
        const r = svgImage.getBoundingClientRect();
        return { x: Math.max(0, Math.min(100, (cx - r.left) / r.width * 100)), y: Math.max(0, Math.min(100, (cy - r.top) / r.height * 100)) };
    }
    function selecionar(m) {
        if (selecionado) selecionado.classList.remove('is-selecionado');
        selecionado = m;
        if (m) m.classList.add('is-selecionado');
    }
    // deslocamento da legenda em relação ao ícone, em múltiplos do tamanho do ícone (= fonte)
    function deslocRotulo(m) {
        const ic = m.querySelector('.marker-icone').getBoundingClientRect();
        const lb = m.querySelector('.marker-label').getBoundingClientRect();
        return { dx: ((lb.left + lb.width / 2) - (ic.left + ic.width / 2)) / ic.width, dy: ((lb.top + lb.height / 2) - (ic.top + ic.height / 2)) / ic.width };
    }

    // ---------- zoom preservado entre recarregamentos ----------
    function salvarZoom() {
        try { const p = panzoom.getPan(); sessionStorage.setItem(CHAVE_ZOOM, JSON.stringify({ s: panzoom.getScale(), x: p.x, y: p.y })); } catch (e) {}
    }
    function restaurarZoom() {
        try {
            const z = JSON.parse(sessionStorage.getItem(CHAVE_ZOOM) || 'null');
            if (z && z.s) { panzoom.zoom(z.s, { animate: false }); setTimeout(() => panzoom.pan(z.x, z.y, { animate: false }), 0); return true; }
        } catch (e) {}
        return false;
    }

    // ---------- formulário ----------
    function rotaMark(id) { return URL_MARK.replace('__SALA__', id); }

    function atualizarAcao() {
        const id = salaSelect.value, nova = id === '__nova__';
        groupNovaSala.style.display = nova ? 'block' : 'none';
        inputNomeNova.required = nova;
        methodInput.disabled = nova;
        if (nova) { mainForm.action = URL_CRIAR_E_MARCAR; inputDescricao.value = ''; setTimeout(() => inputNomeNova.focus(), 0); return; }
        mainForm.action = id ? rotaMark(id) : '';
        inputDescricao.value = id ? (salaSelect.options[salaSelect.selectedIndex].dataset.descricao || '') : '';
    }
    salaSelect.addEventListener('change', atualizarAcao);

    function posicionarPopover(ev) {
        const vr = viewport.getBoundingClientRect();
        popoverForm.style.display = 'block';
        const w = popoverForm.offsetWidth || 280, h = popoverForm.offsetHeight || 320;
        let x = ev.clientX - vr.left, y = ev.clientY - vr.top;
        if (x + w > vr.width) x -= w;
        if (y + h > vr.height) y -= h;
        popoverForm.style.left = Math.max(10, x) + 'px';
        popoverForm.style.top = Math.max(10, y) + 'px';
    }

    function abrirCriacao(pct, ev) {
        closeForm();
        contexto = { modo: 'criar', icone: pct };
        $('formTitle').innerText = 'Selecione a Sala/Ambiente:';
        inputX.value = pct.x.toFixed(2);
        inputY.value = pct.y.toFixed(2);
        // sem salas pendentes: já abre no modo de criar
        salaSelect.value = salaSelect.options.length <= 2 ? '__nova__' : '';
        groupSalaSelect.style.display = 'block';
        salaSelect.required = true;
        atualizarAcao();
        $('btnRemover').style.display = 'none';
        posicionarPopover(ev);
    }

    function abrirEdicao(m, ev) {
        closeForm();
        selecionar(m);
        contexto = { modo: 'editar', marker: m, posOriginal: m.dataset.labelposition || 'right' };
        $('formTitle').innerText = 'Editar Sala/Ambiente: ' + m.dataset.nome;
        groupSalaSelect.style.display = 'none';
        salaSelect.required = false;
        groupNovaSala.style.display = 'none';
        inputNomeNova.required = false;
        methodInput.disabled = false;
        mainForm.action = rotaMark(m.dataset.id);
        inputX.value = parseFloat(m.style.left).toFixed(2);
        inputY.value = parseFloat(m.style.top).toFixed(2);
        inputFontsize.value = m.dataset.fontsize || 12;
        inputDescricao.value = m.dataset.descricao || '';
        posSel.value = contexto.posOriginal;
        deleteForm.action = URL_UNMARK.replace('__SALA__', m.dataset.id);
        $('btnRemover').style.display = '';
        posicionarPopover(ev);
    }

    mainForm.addEventListener('submit', function (e) {
        if (!mainForm.getAttribute('action')) {
            e.preventDefault();
            alert('Selecione uma sala/ambiente ou escolha "+ Nova sala/ambiente…".');
            return;
        }
        // o x/y é o centro do ícone: mudar a legenda ou a fonte não mexe no ícone
        inputDx.value = inputDy.value = '';
        const pos = posSel.value;
        if (pos === 'livre') {
            if (contexto && contexto.modo === 'editar' && contexto.posOriginal !== 'livre') {
                const d = deslocRotulo(contexto.marker);
                inputDx.value = d.dx.toFixed(2); inputDy.value = d.dy.toFixed(2);
            } else if (!contexto || contexto.modo === 'criar') {
                inputDx.value = '2.2'; inputDy.value = '-1.6';
            }
        }
        if (panzoom) salvarZoom();
    });
    deleteForm.addEventListener('submit', () => { if (panzoom) salvarZoom(); });

    window.closeForm = function () {
        popoverForm.style.display = 'none';
        contexto = null;
        salaSelect.value = '';
        inputDescricao.value = '';
        inputNomeNova.value = '';
        groupNovaSala.style.display = 'none';
        inputNomeNova.required = false;
        methodInput.disabled = false;
        posSel.value = 'right';
        inputFontsize.value = {{ $fonteComum }};
    };

    // ---------- salvar posição (arrastar) ----------
    async function salvarPosicao(m) {
        const corpo = { x: parseFloat(m.style.left).toFixed(2), y: parseFloat(m.style.top).toFixed(2), planta_id: PLANTA_ID };
        if (m.classList.contains('pos-livre')) { corpo.label_dx = (+m.dataset.dx).toFixed(2); corpo.label_dy = (+m.dataset.dy).toFixed(2); }
        const r = await fetch(rotaMark(m.dataset.id), {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify(corpo),
        });
        if (!r.ok) toast(await mensagemErro(r, 'Erro ao salvar a posição.'), 'err');
    }

    function ligarArraste() {
        panzoomTarget.querySelectorAll('.marker-sala').forEach(m => {
            m.addEventListener('pointerdown', function (e) {
                // travado: o arraste move a planta, nunca a marcação; o clique abre a edição
                if (travado.ligado) { travado.avisar(); return; }
                e.stopPropagation();
                e.preventDefault();
                const rotulo = m.classList.contains('pos-livre') && e.target.closest('.marker-label');
                const ic = m.querySelector('.marker-icone').getBoundingClientRect();
                const offX = e.clientX - (ic.left + ic.width / 2), offY = e.clientY - (ic.top + ic.height / 2);
                const x0 = e.clientX, y0 = e.clientY;
                let moveu = false;
                panzoom.setOptions({ disablePan: true });
                selecionar(m);

                const mover = ev => {
                    if (!moveu && Math.abs(ev.clientX - x0) <= 3 && Math.abs(ev.clientY - y0) <= 3) return;
                    moveu = true;
                    justDragged = true;
                    popoverForm.style.display = 'none';
                    if (rotulo) {
                        const icNow = m.querySelector('.marker-icone').getBoundingClientRect();
                        const dx = (ev.clientX - (icNow.left + icNow.width / 2)) / icNow.width;
                        const dy = (ev.clientY - (icNow.top + icNow.height / 2)) / icNow.width;
                        m.dataset.dx = dx; m.dataset.dy = dy;
                        const lb = m.querySelector('.marker-label');
                        lb.style.left = `calc(var(--fs) * ${dx.toFixed(2)})`;
                        lb.style.top = `calc(var(--fs) * ${dy.toFixed(2)})`;
                        window.atualizarLinhasGuia(m.parentNode);
                        return;
                    }
                    const p = telaParaPct(ev.clientX - offX, ev.clientY - offY);
                    m.style.left = p.x.toFixed(2) + '%';
                    m.style.top = p.y.toFixed(2) + '%';
                };
                const soltar = ev => {
                    document.removeEventListener('pointermove', mover);
                    document.removeEventListener('pointerup', soltar);
                    panzoom.setOptions({ disablePan: false });
                    if (moveu) { salvarPosicao(m); setTimeout(() => justDragged = false, 100); }
                    else abrirEdicao(m, ev);
                };
                document.addEventListener('pointermove', mover);
                document.addEventListener('pointerup', soltar);
            });
        });
    }

    // ---------- panzoom ----------
    function initPanzoom() {
        panzoom = Panzoom(panzoomTarget, { maxScale: 12, minScale: 0.8, contain: 'outside' });
        setTimeout(() => { if (!restaurarZoom()) panzoom.reset(); }, 50);
        panzoomTarget.addEventListener('panzoomend', salvarZoom);
        viewport.addEventListener('wheel', panzoom.zoomWithWheel);
        $('btnZoomIn').addEventListener('click', () => { panzoom.zoomIn(); setTimeout(salvarZoom, 300); });
        $('btnZoomOut').addEventListener('click', () => { panzoom.zoomOut(); setTimeout(salvarZoom, 300); });
        $('btnZoomReset').addEventListener('click', () => { panzoom.reset(); setTimeout(salvarZoom, 300); });

        let sx = 0, sy = 0;
        panzoomTarget.addEventListener('pointerdown', e => { sx = e.clientX; sy = e.clientY; });
        panzoomTarget.addEventListener('panzoomend', function (e) {
            if (justDragged) return;
            const ev = e.detail.originalEvent;
            if (!ev || Math.hypot(ev.clientX - sx, ev.clientY - sy) > 5) return;   // foi arraste da planta
            const alvo = document.elementFromPoint(ev.clientX, ev.clientY);
            if (!alvo) return;
            const m = alvo.closest('.marker-sala');
            if (m && panzoomTarget.contains(m)) abrirEdicao(m, ev);
            else if (alvo === svgImage) { selecionar(null); abrirCriacao(telaParaPct(ev.clientX, ev.clientY), ev); }
        });

        ligarArraste();
        window.atualizarLinhasGuia(panzoomTarget);
        travado.desenhar();
    }

    // ---------- fonte de todas as salas ----------
    $('btnFonteGlobal').addEventListener('click', async function () {
        const fs = parseInt($('fonteGlobal').value, 10);
        if (!(fs >= 2 && fs <= 50)) { toast('A fonte deve ficar entre 2 e 50 px.', 'err'); return; }
        if (!confirm(`Mudar a fonte de TODAS as salas/ambientes desta planta para ${fs} px?`)) return;
        const r = await fetch(URL_FONTE, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ tipo: 'salas', fontsize: fs }),
        });
        if (!r.ok) { toast(await mensagemErro(r, 'Erro ao mudar a fonte.'), 'err'); return; }
        if (panzoom) salvarZoom();
        window.location.reload();   // os ícones ficam no mesmo lugar: só a fonte muda
    });

    window.addEventListener('keydown', e => { if (e.key === 'Escape') { closeForm(); selecionar(null); } });

    // ---------- início: marcações antigas passam a ser presas pelo ícone (uma vez só) ----------
    async function iniciar() {
        try {
            if (await window.ancorarMarcacoesAntigas(URL_ANCORAR, csrfToken)) { window.location.reload(); return; }
        } catch (e) { console.error(e); }
        initPanzoom();
    }
    if (svgImage.complete) iniciar(); else svgImage.addEventListener('load', iniciar);

    // Bloqueio do zoom do navegador (Ctrl + roda / Ctrl +/-): o zoom é o da planta
    window.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && ['+', '=', '-', '_', '0'].includes(e.key)) { e.preventDefault(); e.stopPropagation(); }
    }, true);
    window.addEventListener('wheel', function (e) { if (e.ctrlKey || e.metaKey) e.preventDefault(); }, { passive: false });
</script>
@endsection
