@extends('main')

{{--
    Wi-Fi do prédio: todas as plantas, do andar mais alto para o mais baixo, uma embaixo da outra.
    Cada planta é a página de cobertura embutida (?embed=1) num quadro próprio, com zoom e mapa de calor
    independentes; a barra daqui (banda, intensidade, contorno, salas) vale para todas.
--}}

@section('content')
<style>
    .wp-barra { position: sticky; top: 0; z-index: 20; display: flex; flex-wrap: wrap; gap: 8px 14px; align-items: center;
        background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 10px; margin-bottom: 12px; font-size: 13px; }
    .wp-barra .sep { width: 1px; align-self: stretch; background: #cbd5e1; }
    .wp-banda .btn.ativo { background: #0d6efd; color: #fff; border-color: #0d6efd; }
    .wp-andares a { font-size: 12px; padding: 2px 8px; }
    .wp-legenda { display: flex; align-items: center; gap: 6px; font-size: 11px; color: #475569; }
    .wp-legenda .barra { width: 180px; height: 10px; border-radius: 3px; border: 1px solid rgba(0,0,0,.2); }
    .wp-andar { margin-bottom: 18px; scroll-margin-top: 70px; }
    .wp-andar-titulo { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; border-bottom: 2px solid #e2e8f0; margin-bottom: 6px; padding-bottom: 2px; }
    .wp-andar-titulo h2 { font-size: 1.1rem; margin: 0; font-weight: 700; }
    .wp-andar.foco .wp-andar-titulo { border-color: #0d6efd; }
    .wp-quadro { width: 100%; border: 0; display: block; background: #fff; min-height: 160px; }
    .wp-carregando { color: #94a3b8; font-size: 12px; }
</style>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
    <div>
        <h1 class="h4 mb-0"><i class="fas fa-wifi"></i> Wi-Fi: {{ $predio->nome }}</h1>
        <small class="text-muted">Cobertura estimada (aproximada) · {{ $plantas->count() }} {{ $plantas->count() === 1 ? 'planta' : 'plantas' }}, do andar mais alto para o mais baixo</small>
    </div>
    <div class="d-flex gap-2">
        @can('admin')
            <a href="{{ route('predios.wifi', ['predio' => $predio]) }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-pen"></i> Editar APs</a>
        @endcan
        <a href="{{ route('home') }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>
    </div>
</div>

<div class="wp-barra">
    <strong>Banda:</strong>
    <div class="btn-group btn-group-sm wp-banda" role="group">
        <button type="button" class="btn btn-outline-primary" data-banda="5g">5 GHz</button>
        <button type="button" class="btn btn-outline-primary" data-banda="2g">2,4 GHz</button>
    </div>
    <span class="sep"></span>
    <label class="mb-0 d-inline-flex align-items-center gap-1">Intensidade <input type="range" id="wp-opacidade" min="0.2" max="1" step="0.05" value="0.8"></label>
    <label class="mb-0 d-inline-flex align-items-center gap-1" title="Até que sinal o mapa é colorido; a linha marca essa borda">Contorno em
        <select id="wp-limite" class="form-select form-select-sm" style="width: auto;">
            <option value="-50">−50 dBm (amarelo)</option>
            <option value="-60">−60 dBm (verde)</option>
            <option value="-67">−67 dBm (voz e vídeo)</option>
            <option value="-75">−75 dBm (navegação)</option>
            <option value="-85">−85 dBm (limite)</option>
        </select>
    </label>
    <label class="mb-0 d-inline-flex align-items-center gap-1"><input type="checkbox" id="wp-salas" checked> Nomes das salas</label>
    <span class="sep"></span>
    <div class="wp-legenda" title="Sinal estimado do AP até um cliente a 1 m do piso">
        <span>forte</span><span class="barra" id="wp-barra-cores"></span><span>fraco</span>
    </div>
    @if($plantas->count() > 1)
        <span class="sep"></span>
        <nav class="wp-andares d-flex flex-wrap gap-1" aria-label="Ir para a planta">
            @foreach($plantas as $p)
                <a href="#planta-{{ $p->id }}" class="btn btn-light btn-sm">{{ $p->name }}</a>
            @endforeach
        </nav>
    @endif
</div>

@foreach($plantas as $p)
    @php [, , $vw, $vh] = $p->viewBox(); @endphp
    <section class="wp-andar {{ $foco === $p->id ? 'foco' : '' }}" id="planta-{{ $p->id }}">
        <div class="wp-andar-titulo">
            <h2><i class="fas fa-layer-group text-muted"></i> {{ $p->name }}</h2>
            <small class="text-muted">{{ $apsPorPlanta[$p->id] ?? 0 }} AP(s) nesta planta</small>
            <span class="wp-carregando" data-carregando>carregando…</span>
            @can('admin')
                <a href="{{ route('plantas.wifi', ['planta' => $p]) }}" class="small ms-auto"><i class="fas fa-pen"></i> editar APs desta planta</a>
            @endcan
        </div>
        <iframe class="wp-quadro" title="Cobertura Wi-Fi: {{ $p->name }}"
                src="{{ route('wifi.publico', ['predio' => $predio, 'planta' => $p, 'embed' => 1]) }}"
                data-proporcao="{{ $vw > 0 ? round($vh / $vw, 4) : 0.5 }}"
                loading="{{ $loop->index < 2 || $foco === $p->id ? 'eager' : 'lazy' }}"></iframe>
    </section>
@endforeach
@endsection

@section('javascripts_bottom')
@parent
<script>
(function () {
    const quadros = [...document.querySelectorAll('.wp-quadro')];
    const FOCO = @json($foco);

    // mesma escala de cores da página da planta
    const CORES = [[220, 38, 38], [244, 114, 54], [240, 205, 70], [196, 222, 80], [74, 200, 84], [45, 196, 170], [56, 132, 222], [48, 72, 190]];
    document.getElementById('wp-barra-cores').style.background =
        `linear-gradient(90deg, ${CORES.map(c => `rgb(${c.join(',')})`).join(', ')})`;

    // estado da barra: banda e contorno são os mesmos que a página da planta guarda no navegador
    const estado = { banda: '5g', limite: '-67', opacidade: '0.8', salas: true };
    try {
        estado.banda = localStorage.getItem('wf-banda') || '5g';
        estado.limite = String(localStorage.getItem('wf-contorno') || -67);
    } catch (e) {}
    const elLimite = document.getElementById('wp-limite');
    elLimite.value = estado.limite;
    if (!elLimite.value) { estado.limite = '-67'; elLimite.value = '-67'; }

    // aplica a barra dentro de um quadro (mesmo site: dá para mexer nos controles da planta)
    function aplicar(quadro) {
        let doc;
        try { doc = quadro.contentDocument; } catch (e) { return; }
        if (!doc || !doc.getElementById('wf-limite')) return;
        const disparar = (el, tipo) => el.dispatchEvent(new Event(tipo, { bubbles: true }));

        const btn = doc.querySelector(`.wf-banda .btn[data-banda="${estado.banda}"]`);
        if (btn && !btn.classList.contains('ativo')) btn.click();
        const op = doc.getElementById('wf-opacidade');
        if (op.value !== estado.opacidade) { op.value = estado.opacidade; disparar(op, 'input'); }
        const li = doc.getElementById('wf-limite');
        if (li.value !== estado.limite) { li.value = estado.limite; disparar(li, 'change'); }
        const sa = doc.getElementById('wf-ver-salas');
        if (sa.checked !== estado.salas) { sa.checked = estado.salas; disparar(sa, 'change'); }
    }
    const aplicarTodos = () => quadros.forEach(aplicar);

    // altura do quadro = até o fim do bloco da planta (o scrollHeight do documento nunca fica menor que o quadro)
    const conteudo = q => { try { return q.contentDocument.querySelector('[data-foco-alvo]'); } catch (e) { return null; } };
    function ajustarAltura(quadro) {
        const el = conteudo(quadro);
        if (el) quadro.style.height = Math.ceil(el.getBoundingClientRect().bottom + 6) + 'px';
    }

    quadros.forEach(q => {
        // antes de carregar, reserva a altura aproximada da planta
        q.style.height = Math.round(q.clientWidth * Number(q.dataset.proporcao || 0.5) + 60) + 'px';
        q.addEventListener('load', () => {
            q.closest('.wp-andar').querySelector('[data-carregando]')?.remove();
            ajustarAltura(q);
            aplicar(q);
            setTimeout(() => { aplicar(q); ajustarAltura(q); }, 800);   // a planta termina de montar depois do load
            try {
                new ResizeObserver(() => ajustarAltura(q)).observe(conteudo(q));
            } catch (e) {}
        });
    });

    // ---- barra
    function marcarBanda() {
        document.querySelectorAll('.wp-banda .btn').forEach(b => b.classList.toggle('ativo', b.dataset.banda === estado.banda));
    }
    marcarBanda();
    document.querySelectorAll('.wp-banda .btn').forEach(b => b.addEventListener('click', () => {
        estado.banda = b.dataset.banda; marcarBanda(); aplicarTodos();
    }));
    document.getElementById('wp-opacidade').addEventListener('input', function () { estado.opacidade = this.value; aplicarTodos(); });
    elLimite.addEventListener('change', function () { estado.limite = this.value; aplicarTodos(); });
    document.getElementById('wp-salas').addEventListener('change', function () { estado.salas = this.checked; aplicarTodos(); });

    // aberta pelo endereço de uma planta (/wifi/prédio/planta): rola até ela
    if (FOCO) {
        const alvo = document.getElementById('planta-' + FOCO);
        if (alvo) setTimeout(() => alvo.scrollIntoView({ block: 'start' }), 100);
    }
})();
</script>
@endsection
