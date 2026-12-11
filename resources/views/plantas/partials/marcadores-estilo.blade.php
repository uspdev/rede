{{--
    Estilo comum das marcações (pontos e salas) presas pelo ícone.
    O elemento .marker-ancorado fica com tamanho zero exatamente no x/y salvo (centro do ícone);
    o ícone e a legenda são posicionados a partir desse ponto. Assim a posição do ícone não depende
    da fonte, do tamanho da tela, do zoom da planta nem do zoom do navegador.
    Variáveis CSS no marcador: --fs (tamanho da fonte/ícone) e --esp (espaço entre ícone e legenda).
--}}
@once
<style>
    .marker-ancorado { position: absolute; width: 0; height: 0; }
    .marker-ancorado > .marker-icone { position: absolute; left: 0; top: 0; transform: translate(-50%, -50%); }
    .marker-ancorado > .marker-label { position: absolute; left: 0; top: 0; }
    .marker-ancorado.pos-right > .marker-label  { transform: translate(calc(var(--fs) / 2 + var(--esp)), -50%); }
    .marker-ancorado.pos-left > .marker-label   { transform: translate(calc(-100% - var(--fs) / 2 - var(--esp)), -50%); }
    .marker-ancorado.pos-top > .marker-label    { transform: translate(-50%, calc(-100% - var(--fs) / 2 - var(--esp))); }
    .marker-ancorado.pos-bottom > .marker-label { transform: translate(-50%, calc(var(--fs) / 2 + var(--esp))); }
    /* pontos: acima/abaixo com o texto na vertical (como sempre foi) */
    .marker-ancorado.texto-vertical.pos-top > .marker-label,
    .marker-ancorado.texto-vertical.pos-bottom > .marker-label { writing-mode: vertical-rl; }
    .marker-ancorado.texto-vertical.pos-top > .marker-label    { transform: translate(-50%, calc(-100% - var(--fs) / 2 - var(--esp))) rotate(180deg); }
    .marker-ancorado.texto-vertical.pos-bottom > .marker-label { transform: translate(-50%, calc(var(--fs) / 2 + var(--esp))) rotate(180deg); }
    /* livre: a legenda fica onde foi arrastada (label_dx/label_dy, em múltiplos de --fs), com linha guia */
    .marker-ancorado.pos-livre > .marker-label { transform: translate(-50%, -50%); }
    /* a caixa do marcador ancorado tem tamanho zero: o ícone e o nome é que recebem clique/arraste */
    .marker-ancorado > .marker-icone, .marker-ancorado > .marker-label { pointer-events: auto !important; }
    .marker-ancorado .marker-linha { position: absolute; left: 0; top: 0; width: 1px; height: 1px; overflow: visible; pointer-events: none; }

    .marker-ancorado.is-destaque > .marker-icone { filter: drop-shadow(0 0 3px #facc15) drop-shadow(0 0 6px #f59e0b); animation: marker-pulso-ancorado 0.9s ease-in-out infinite; }
    .marker-item:not(.marker-ancorado).is-destaque .marker-icone { filter: drop-shadow(0 0 3px #facc15) drop-shadow(0 0 6px #f59e0b); animation: marker-pulso 0.9s ease-in-out infinite; }
    @keyframes marker-pulso { 50% { transform: scale(1.6); } }
    @keyframes marker-pulso-ancorado { 0%, 100% { transform: translate(-50%, -50%); } 50% { transform: translate(-50%, -50%) scale(1.6); } }
</style>
<script>
    // Liga a linha guia ao rótulo nos marcadores com legenda livre (recalcula ao mudar tamanho/posição)
    window.atualizarLinhasGuia = function (raiz) {
        (raiz || document).querySelectorAll('.pos-livre, .marker-livre').forEach(function (m) {
            var label = m.querySelector('.marker-label');
            var linha = m.querySelector('.marker-linha line');
            if (!label || !linha) return;
            linha.setAttribute('x2', label.offsetLeft);
            linha.setAttribute('y2', label.offsetTop);
        });
    };
    document.addEventListener('DOMContentLoaded', function () { window.atualizarLinhasGuia(); });
</script>
@endonce
