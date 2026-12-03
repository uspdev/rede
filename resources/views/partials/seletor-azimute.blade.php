{{--
    Seletor visual de azimute (bússola). Controla um <input> existente (número ou range) pelo id:
        @include('partials.seletor-azimute', ['input' => 'azimute'])
    Clique/arraste no círculo gira de 5 em 5° (com Shift, grau a grau). 0° = topo da planta, sentido horário.
    Mudanças feitas no input por outro código: chame window.atualizarSeletoresAzimute().
    O seletor dispara o evento "input" no input controlado, então os listeners existentes continuam valendo.
--}}
@once
<style>
    .az-seletor { display: inline-flex; flex-direction: column; align-items: center; gap: 4px; user-select: none; }
    .az-seletor svg { cursor: pointer; touch-action: none; display: block; }
    .az-seletor .az-fundo { fill: #f8fafc; stroke: #94a3b8; stroke-width: 1.5; }
    .az-seletor .az-marca { stroke: #94a3b8; stroke-width: 1.5; }
    .az-seletor .az-marca.maior { stroke: #475569; stroke-width: 2; }
    .az-seletor .az-topo { font: 700 9px system-ui, sans-serif; fill: #475569; text-anchor: middle; }
    .az-seletor .az-cone { fill: rgba(29, 78, 216, .16); }
    .az-seletor .az-seta { stroke: #1d4ed8; stroke-width: 3.5; stroke-linecap: round; }
    .az-seletor .az-ponta { fill: #1d4ed8; }
    .az-seletor .az-centro { fill: #1d4ed8; stroke: #fff; stroke-width: 2; }
    .az-seletor .az-valor { font: 700 13px system-ui, sans-serif; color: #1d4ed8; }
    .az-seletor .az-atalhos { display: grid; grid-template-columns: repeat(8, auto); gap: 2px; }
    .az-seletor .az-atalhos button { border: 1px solid #cbd5e1; background: #fff; border-radius: 4px; padding: 0 5px; font-size: 13px; line-height: 20px; cursor: pointer; }
    .az-seletor .az-atalhos button:hover { background: #e0ecff; border-color: #0d6efd; }
    .az-seletor.desativado { opacity: .45; pointer-events: none; }
</style>
<script>
(function () {
    const NS = 'http://www.w3.org/2000/svg';
    function el(tag, attrs, pai) {
        const e = document.createElementNS(NS, tag);
        for (const k in attrs) e.setAttribute(k, attrs[k]);
        pai.appendChild(e);
        return e;
    }
    function montar(caixa) {
        const input = document.getElementById(caixa.dataset.input);
        if (!input || caixa.dataset.pronto) return;
        caixa.dataset.pronto = '1';
        const T = 120, C = T / 2, R = 46;
        const svg = el('svg', { width: T, height: T + 8, viewBox: `0 -8 ${T} ${T + 8}` }, caixa);
        el('text', { x: C, y: -1, class: 'az-topo' }, svg).textContent = 'topo da planta';
        el('circle', { cx: C, cy: C, r: R, class: 'az-fundo' }, svg);
        for (let a = 0; a < 360; a += 15) {
            const maior = a % 45 === 0, r0 = maior ? R - 9 : R - 5, rad = a * Math.PI / 180;
            el('line', { x1: C + Math.sin(rad) * r0, y1: C - Math.cos(rad) * r0, x2: C + Math.sin(rad) * R, y2: C - Math.cos(rad) * R,
                class: 'az-marca' + (maior ? ' maior' : '') }, svg);
        }
        // cone de cobertura (frente do AP) + seta
        const grupo = el('g', {}, svg);
        el('path', { d: `M${C},${C} L${C - 30},${C - 40} A50,50 0 0 1 ${C + 30},${C - 40} Z`, class: 'az-cone' }, grupo);
        el('line', { x1: C, y1: C, x2: C, y2: C - R + 12, class: 'az-seta' }, grupo);
        el('path', { d: `M${C - 7},${C - R + 16} L${C},${C - R + 3} L${C + 7},${C - R + 16} Z`, class: 'az-ponta' }, grupo);
        el('circle', { cx: C, cy: C, r: 6, class: 'az-centro' }, svg);

        const valor = document.createElement('div');
        valor.className = 'az-valor';
        caixa.appendChild(valor);

        const atalhos = document.createElement('div');
        atalhos.className = 'az-atalhos';
        [['↑', 0], ['↗', 45], ['→', 90], ['↘', 135], ['↓', 180], ['↙', 225], ['←', 270], ['↖', 315]].forEach(([s, a]) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = s;
            b.title = a + '°';
            b.addEventListener('click', () => definir(a));
            atalhos.appendChild(b);
        });
        caixa.appendChild(atalhos);

        function desenhar() {
            const a = ((parseInt(input.value, 10) || 0) % 360 + 360) % 360;
            grupo.setAttribute('transform', `rotate(${a} ${C} ${C})`);
            valor.textContent = a + '°';
        }
        function definir(a) {
            a = ((Math.round(a) % 360) + 360) % 360;
            if (String(a) === String(input.value)) return;
            input.value = a;
            desenhar();
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        function doPonteiro(ev) {
            const r = svg.getBoundingClientRect();
            const cx = r.left + r.width / 2, cy = r.top + (C + 8) * r.height / (T + 8);
            const a = Math.atan2(ev.clientX - cx, -(ev.clientY - cy)) * 180 / Math.PI;
            return ev.shiftKey ? a : Math.round(a / 5) * 5;
        }
        svg.addEventListener('pointerdown', (ev) => {
            ev.preventDefault();
            svg.setPointerCapture(ev.pointerId);
            definir(doPonteiro(ev));
            const mover = (e) => definir(doPonteiro(e));
            const soltar = () => { svg.removeEventListener('pointermove', mover); svg.removeEventListener('pointerup', soltar); };
            svg.addEventListener('pointermove', mover);
            svg.addEventListener('pointerup', soltar);
        });
        input.addEventListener('input', desenhar);
        caixa._desenhar = desenhar;
        desenhar();
    }
    window.atualizarSeletoresAzimute = function () {
        document.querySelectorAll('.az-seletor').forEach(c => { montar(c); if (c._desenhar) c._desenhar(); });
    };
    document.addEventListener('DOMContentLoaded', window.atualizarSeletoresAzimute);
})();
</script>
@endonce
<div class="az-seletor" data-input="{{ $input }}" title="Clique ou arraste para girar (Shift: grau a grau)"></div>
