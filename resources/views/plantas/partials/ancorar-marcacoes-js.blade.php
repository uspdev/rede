{{--
    Conversão única das marcações antigas (x/y = centro do conjunto ícone + nome) para x/y = centro do ícone.
    Mede onde cada ícone aparece agora na tela e grava; o que se vê não muda e, a partir daí,
    fonte, legenda, zoom e tamanho da tela não deslocam mais a marcação.
    Uso: await window.ancorarMarcacoesAntigas(url, csrfToken)  → true se converteu alguma (recarregar a página)
--}}
<script>
window.ancorarMarcacoesAntigas = async function (url, csrf) {
    const antigas = [...document.querySelectorAll('.marker-legado')];
    if (!antigas.length) return false;
    if (document.fonts && document.fonts.ready) await document.fonts.ready;

    const dados = { pontos: [], salas: [] };
    antigas.forEach(m => {
        const base = m.offsetParent;
        const icone = m.querySelector('.marker-icone');
        if (!base || !icone) return;
        const b = base.getBoundingClientRect(), r = icone.getBoundingClientRect();
        if (!b.width || !b.height) return;
        const item = {
            id: Number(m.dataset.id),
            x: Math.max(0, Math.min(100, (r.left + r.width / 2 - b.left) / b.width * 100)),
            y: Math.max(0, Math.min(100, (r.top + r.height / 2 - b.top) / b.height * 100)),
        };
        (m.classList.contains('marker-sala') ? dados.salas : dados.pontos).push(item);
    });
    if (!dados.pontos.length && !dados.salas.length) return false;

    const r = await fetch(url, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(dados),
    });
    return r.ok;
};
</script>
