{{--
    Trava das posições das marcações (pontos e salas). Destravado (padrão): arrasta normalmente. Travado: arrastar move só a planta,
    zoom e cliques nunca tiram uma marcação do lugar; destravado: dá para arrastar as marcações.
    Fica lembrado no navegador. Uso: travado.ligado (true/false); botão #btnTravar.
--}}
<script>
window.travado = (function () {
    const CHAVE = 'marcacoes-travadas';
    const CHAVE_V2 = CHAVE + '-v2'; // o padrão mudou para destravado: ignora a preferência antiga
    const estado = { ligado: false };
    try { estado.ligado = localStorage.getItem(CHAVE_V2) === '1'; } catch (e) {}
    function desenhar() {
        const b = document.getElementById('btnTravar');
        if (!b) return;
        b.innerHTML = estado.ligado ? '🔒 Posições travadas' : '🔓 Arrastar liberado';
        b.style.background = estado.ligado ? '#fff' : '#fff3cd';
        b.style.borderColor = estado.ligado ? '#94a3b8' : '#f59e0b';
        document.querySelectorAll('.marker-item').forEach(m => m.style.cursor = estado.ligado ? 'pointer' : 'grab');
    }
    document.addEventListener('DOMContentLoaded', function () {
        const b = document.getElementById('btnTravar');
        if (b) b.addEventListener('click', function () {
            estado.ligado = !estado.ligado;
            try { localStorage.setItem(CHAVE_V2, estado.ligado ? '1' : '0'); } catch (e) {}
            desenhar();
        });
        desenhar();
    });
    // aviso quando tentam arrastar com a trava ligada
    let ultimoAviso = 0;
    function avisar() {
        if (Date.now() - ultimoAviso < 4000) return;
        ultimoAviso = Date.now();
        let d = document.getElementById('aviso-trava');
        if (!d) {
            d = document.createElement('div');
            d.id = 'aviso-trava';
            d.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:3000;background:#1e293b;color:#fff;padding:9px 16px;border-radius:6px;font-size:13px;box-shadow:0 4px 12px rgba(0,0,0,.25);transition:opacity .3s;pointer-events:none;';
            document.body.appendChild(d);
        }
        d.textContent = '🔒 Posições travadas: clique em "Posições travadas" na barra para liberar o arraste.';
        d.style.opacity = '1';
        clearTimeout(d._t);
        d._t = setTimeout(() => d.style.opacity = '0', 3500);
    }
    estado.avisar = avisar;
    estado.desenhar = desenhar;
    return estado;
})();
</script>
