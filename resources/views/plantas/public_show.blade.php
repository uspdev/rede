@extends('main')

@section('content')
<!-- Inclusão do Panzoom via CDN -->
<script src="https://unpkg.com/@panzoom/panzoom@4.5.1/dist/panzoom.min.js"></script>

@php
    // Também serve ao relatório de obra (público): $relatorio, $urlImagem, $imprimirUrl, $salasPlanta
    $relatorio = $relatorio ?? null;
    $urlImagem = $urlImagem ?? route('plantas.show', ['predio' => $planta->predio_id, 'planta' => $planta]);
    $imprimirUrl = $imprimirUrl ?? route('plantas.imprimir', ['planta' => $planta]);
    $salasPlanta = $salasPlanta ?? $planta->salas;
    $salasDoRelatorio = $relatorio ? $relatorio->salas->pluck('id')->all() : null;
    // Obtém os tipos de porta únicos presentes nos pontos
    $tiposPorta = $markers->pluck('tipoPorta')->unique('id')->filter();
@endphp

<div class="container-fluid py-3">
    @if($relatorio)
        @include('relatorios-obra.partials.cabecalho-publico', ['relatorio' => $relatorio, 'planta' => $planta, 'markers' => $markers, 'percursos' => $percursos])
    @endif
    <!-- Controles Superiores -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
        <!-- Botão Voltar (a lista de plantas é só para admin) -->
        @if($relatorio)
            <span class="text-muted small"><i class="fas fa-map"></i> Planta {{ $planta->name }} · {{ $planta->predio?->nome }}</span>
        @elsecan('admin')
            <a href="{{ route('plantas.index', ['predio' => $planta->predio_id]) }}" style="text-decoration: none; color: #000; background-color: #f0f0f0; padding: 6px 12px; border-radius: 4px; font-size: 14px;">
                &larr; Voltar
            </a>
        @else
            <h1 class="h5 mb-0">{{ $planta->name }} <small class="text-muted">· {{ $planta->predio?->nome }}</small></h1>
        @endif

        <!-- Lado Direito: Controles de Zoom + Botão PDF -->
        <div style="display: flex; gap: 10px; align-items: center;">
            
            <!-- Botão Gerar PDF -->
            <a href="{{ $imprimirUrl }}" target="_blank" style="text-decoration: none; color: #fff; background-color: #0d6efd; padding: 6px 12px; border-radius: 4px; font-size: 13px; font-weight: bold; display: flex; align-items: center; gap: 5px;">
                🖨 Imprimir / PDF
            </a>

            <!-- Barra de Controles de Zoom -->
            <div style="display: flex; gap: 5px; align-items: center; background: #f8fafc; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 6px;">
                <button type="button" id="btnZoomIn" style="padding: 4px 10px; font-weight: bold; cursor: pointer;">+</button>
                <button type="button" id="btnZoomOut" style="padding: 4px 10px; font-weight: bold; cursor: pointer;">-</button>
                <button type="button" id="btnZoomReset" style="padding: 4px 10px; cursor: pointer; font-size: 12px;">Redefinir Zoom</button>
                <span style="font-size: 11px; color: #64748b; margin-left: 5px;">(Use o scroll do mouse ou clique e arraste para mover)</span>
            </div>

        </div>
    </div>

    <!-- Painel de Legenda e Filtros por Tipo de Porta -->
    <div class="card mb-3 shadow-sm border-0 bg-white">
        <div class="card-body py-2 px-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-2">
                    <strong class="text-dark" style="font-size: 14px;">Filtro / Legenda:</strong>
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none ms-2" id="btnSelectAll" style="font-size: 12px;">Todos</button>
                    <span class="text-muted">|</span>
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none text-muted" id="btnDeselectAll" style="font-size: 12px;">Nenhum</button>
                </div>
                
                <div class="d-flex flex-wrap align-items-center gap-3">
                    @foreach($tiposPorta as $tipo)
                        <label class="d-flex align-items-center gap-1 style-cursor-pointer user-select-none mb-0" style="cursor: pointer; font-size: 13px;">
                            <input type="checkbox" class="filtro-tipo-checkbox" value="{{ $tipo->id }}" checked>
                            <!-- Ícone de Triângulo simulando a cor da porta -->
                            <span style="display: inline-block; width: 0; height: 0; border-left: 6px solid transparent; border-right: 6px solid transparent; border-bottom: 12px solid {{ $tipo->cor }}; margin: 0 3px;"></span>
                            <span class="fw-medium">{{ $tipo->nome }}</span>
                        </label>
                    @endforeach

                    <!-- Opção caso exista algum ponto sem tipo cadastrado -->
                    <label class="d-flex align-items-center gap-1 style-cursor-pointer user-select-none mb-0" style="cursor: pointer; font-size: 13px;">
                        <input type="checkbox" class="filtro-tipo-checkbox" value="0" checked>
                        <span style="display: inline-block; width: 0; height: 0; border-left: 6px solid transparent; border-right: 6px solid transparent; border-bottom: 12px solid #ef4444; margin: 0 3px;"></span>
                        <span class="text-muted">Não definido</span>
                    </label>
                </div>
            </div>
            @if($percursos->isNotEmpty())
                @php $tiposInfra = $percursos->pluck('tipo')->unique()->sort(); @endphp
                <div class="d-flex flex-wrap align-items-center gap-3 mt-2 pt-2" style="border-top: 1px solid #e2e8f0; font-size: 13px;">
                    <label class="d-flex align-items-center gap-1 mb-0" style="cursor: pointer;">
                        <input type="checkbox" id="mostrar-infra" checked>
                        <strong>Infraestrutura:</strong>
                    </label>
                    @foreach($tiposInfra as $tipo)
                        @php $t = \App\Models\PlantaPercurso::TIPOS[$tipo] ?? null; @endphp
                        @if($t)
                            <span class="d-inline-flex align-items-center gap-1">
                                <span style="display:inline-block; width:24px; height:0; border-top: {{ max(2, $t['largura']) }}px {{ $t['traco'] ? 'dashed' : 'solid' }} {{ $t['cor'] }};"></span>
                                {{ $t['nome'] }}
                            </span>
                        @endif
                    @endforeach
                    @if(!$relatorio && Gate::allows('admin'))
                        <a href="{{ route('plantas.percursos', ['planta' => $planta]) }}" class="ml-auto small"><i class="fas fa-pen"></i> editar infraestrutura</a>
                    @endif
                </div>
                <script>
                    document.getElementById('mostrar-infra').addEventListener('change', function () {
                        document.querySelectorAll('.planta-percursos, .percurso-num').forEach(s => s.style.display = this.checked ? '' : 'none');
                    });
                </script>
            @endif
        </div>
    </div>

    <!-- Viewport fixa para conter o zoom -->
    <div id="viewport" style="position: relative; width: 100%; height: 75vh; overflow: hidden; border: 1px solid #ccc; background-color: #f8fafc; border-radius: 6px;" class="mb-4">
        @if($planta->temEscala())
            {{-- barra de escala: acompanha o zoom --}}
            <div id="barra-escala" style="position: absolute; left: 12px; bottom: 12px; z-index: 40; background: rgba(255,255,255,.9); border-radius: 4px; padding: 4px 8px 6px; font: 600 11px/1 system-ui, sans-serif; color: #0f172a; box-shadow: 0 1px 3px rgba(0,0,0,.2); pointer-events: none;">
                <div id="barra-escala-texto" style="text-align: center; margin-bottom: 3px;"></div>
                <div id="barra-escala-barra" style="height: 6px; border: 1.5px solid #0f172a; background: linear-gradient(90deg, #0f172a 50%, #fff 50%);"></div>
            </div>
        @endif

        <!-- Target do Panzoom -->
        @php $recorte = $planta->estilosRecorte(); @endphp
        <div id="panzoom-target" style="position: relative; width: 100%; transform-origin: 0 0; cursor: grab; --escala-marcadores: {{ $planta->escala_marcadores ?? 1 }};">
            <div class="planta-moldura" style="{{ $recorte['moldura'] }}">
                <div class="planta-camada" style="{{ $recorte['camada'] }}">
                    <!-- Imagem SVG da Planta Baixa -->
                    <img id="svg-image" src="{{ $urlImagem }}" style="width: 100%; height: {{ $planta->recorteValido() ? '100%' : 'auto' }}; display: block; user-select: none;" draggable="false" alt="{{ $planta->name }}">

                    <!-- Camada de infraestrutura (eletrocalhas, canaletas, dutos) -->
                    @include('plantas.partials.percursos', ['percursos' => $percursos, 'numerar' => true])

                    <!-- Renderização dos Marcadores Visíveis -->
                    @include('plantas.partials.markers', ['markers' => $markers])
                    @include('salas.partials.markers', ['salas' => $salasPlanta])
                </div>
            </div>
        </div>
    </div>

    @if($percursos->isNotEmpty())
        <!-- Tabela de infraestrutura (mesma numeração da planta) -->
        <div class="card shadow-sm mb-4" id="tabela-infra">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="fas fa-route"></i> Infraestrutura — eletrocalhas, canaletas e dutos</h5>
                @if(!$relatorio && Gate::allows('admin'))
                    <a href="{{ route('plantas.percursos', ['planta' => $planta]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-pen"></i> Editar</a>
                @endif
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th style="width: 60px;">Nº</th><th style="width: 180px;">Tipo</th><th>Descrição / comentário</th>@if($planta->temEscala())<th class="text-end" style="width: 130px;">Comprimento</th>@endif</tr>
                        </thead>
                        <tbody>
                            @foreach($percursos->values() as $i => $percurso)
                                @php $t = $percurso->estilo(); @endphp
                                <tr>
                                    <td>
                                        <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 20px; height: 20px; padding: 0 5px; border-radius: 10px; background: {{ $t['cor'] }}; color: #fff; font-weight: 700; font-size: 12px;">{{ $i + 1 }}</span>
                                    </td>
                                    <td>
                                        <span style="display: inline-block; width: 24px; height: 0; vertical-align: middle; margin-right: 4px; border-top: {{ max(2, $t['largura']) }}px {{ $t['traco'] ? 'dashed' : 'solid' }} {{ $t['cor'] }};"></span>
                                        {{ $t['nome'] }}
                                    </td>
                                    <td>{!! $percurso->descricao ? e($percurso->descricao) : '<span class="text-muted">—</span>' !!}</td>
                                    @if($planta->temEscala())
                                        <td class="text-end">≈ {{ number_format($planta->comprimentoMetros($percurso->pontos ?? []) ?? 0, 1, ',', '.') }} m</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- Tabela Detalhada de Pontos Visíveis Agrupados por Sala -->
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0">Detalhamento dos Pontos por Sala/Ambiente</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Ponto</th>
                            <th>Sala/Ambiente</th>
                            <th>Tipo</th>
                            <th>Comprimento</th>
                            <th>Última atualização</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($markers->groupBy(fn($item) => optional($item->sala)->nome ?? 'Sem Sala/Ambiente Definida') as $nomeSala => $pontosDaSala)
                            @php
                                $salaObj = $pontosDaSala->first()?->sala;
                                $salaKey = Str::slug($nomeSala);
                            @endphp
                            <!-- Cabeçalho da Sala -->
                            <tr class="table-secondary sala-header-row" data-sala-key="{{ $salaKey }}">
                                <td colspan="5" class="fw-bold text-uppercase py-2 text-center">
                                    <i class="bi bi-door-closed me-1"></i> {{ $nomeSala }}
                                    @if($salaObj && !empty($salaObj->descricao))
                                        <span class="text-muted fw-normal text-lowercase"> — {{ $salaObj->descricao }} - Quantidade de pontos na sala/ambiente: <b>{{$pontosDaSala->count()}}</b></span>
                                    @endif
                                </td>
                            </tr>

                            <!-- Pontos Pertencentes à Sala -->
                            @foreach($pontosDaSala as $ponto)
                                @php
                                    $nomePonto = $ponto->rotulo;
                                    $corTipo = optional($ponto->tipoPorta)->cor ?? '#ef4444';
                                    $tipoId = $ponto->tipo_porta_id ?? 0;
                                @endphp
                                <tr class="ponto-row" data-id="{{ $ponto->id }}" title="Clique para localizar na planta" style="cursor: pointer;" data-tipo-id="{{ $tipoId }}" data-sala-key="{{ $salaKey }}" data-tamanho="{{ $ponto->tamanho ?? 0 }}">
                                    <td class="fw-bold ps-4">{{ $nomePonto }}</td>
                                    <td>{{ optional($ponto->sala)->nome ?? '-' }}</td>
                                    <td>
                                        <span class="badge" style="background-color: {{ $corTipo }}; font-weight: 500;">
                                            {{ optional($ponto->tipoPorta)->nome ?? 'Não definido' }}
                                        </span>
                                    </td>
                                    <td>{{ $ponto->tamanho ? number_format($ponto->tamanho, 2, ',', '.') . ' m' : '-' }}</td>
                                    <td>{{ $ponto->updated_at->format('d/m/Y H:i:s') }}</td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    Nenhum ponto.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <!-- Rodapé da Tabela com Total de Pontos e Soma dos Comprimentos -->
                    <tfoot class="table-dark">
                        <tr>
                            <td colspan="2" class="fw-bold">
                                Total de Pontos: <span class="badge bg-light text-dark ms-1" id="total-pontos-visiveis">{{ $markers->count() }}</span>
                            </td>
                            <td class="text-end fw-bold">Comprimento Total de Cabeamento:</td>
                            <td class="fw-bold fs-6" id="soma-comprimento-visivel">
                                {{ number_format($markers->sum('tamanho'), 2, ',', '.') }} m
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    const viewport = document.getElementById('viewport');
    const panzoomTarget = document.getElementById('panzoom-target');
    const svgImage = document.getElementById('svg-image');

    let panzoom;

    function initPanzoom() {
        // planta mais "baixa" que a janela (ex.: muito larga): a área de visualização encolhe até ela,
        // para a planta inteira (ou a região da obra) aparecer sem zoom forçado
        const alturaPlanta = panzoomTarget.getBoundingClientRect().height;
        if (alturaPlanta > 0) viewport.style.height = Math.max(260, Math.min(window.innerHeight * 0.75, alturaPlanta + 2)) + 'px';

        panzoom = Panzoom(panzoomTarget, {
            maxScale: 6,
            minScale: 0.8,
            contain: 'outside'
        });

        setTimeout(() => { panzoom.reset(); }, 50);

        viewport.addEventListener('wheel', panzoom.zoomWithWheel);

        // Barra de escala: metros "redondos" que ocupem ~120 px na tela, no zoom atual
        const ESCALA_M = @json($planta->temEscala() ? $planta->escala_m_por_unidade : null);
        const LARGURA_UN = @json($planta->viewBox()[2]);
        if (ESCALA_M) {
            const atualizarBarra = () => {
                const pxPorMetro = svgImage.getBoundingClientRect().width / (LARGURA_UN * ESCALA_M);
                const passos = [0.5, 1, 2, 5, 10, 20, 25, 50, 100, 200];
                const m = passos.reduce((a, b) => Math.abs(b * pxPorMetro - 120) < Math.abs(a * pxPorMetro - 120) ? b : a);
                document.getElementById('barra-escala-barra').style.width = (m * pxPorMetro) + 'px';
                document.getElementById('barra-escala-texto').textContent = String(m).replace('.', ',') + ' m';
            };
            panzoomTarget.addEventListener('panzoomchange', atualizarBarra);
            setTimeout(atualizarBarra, 120);
        }

        document.getElementById('btnZoomIn').addEventListener('click', panzoom.zoomIn);
        document.getElementById('btnZoomOut').addEventListener('click', panzoom.zoomOut);
        document.getElementById('btnZoomReset').addEventListener('click', panzoom.reset);
    }

    @if($salasDoRelatorio !== null)
        // relatório de obra: salas que não fazem parte da obra ficam apagadas (só orientação)
        (function () {
            const daObra = @json($salasDoRelatorio);
            document.querySelectorAll('#panzoom-target .marker-sala').forEach(m => {
                if (!daObra.includes(Number(m.dataset.id))) m.style.opacity = '.35';
            });
        })();
    @endif

    if (svgImage.complete) {
        initPanzoom();
    } else {
        svgImage.addEventListener('load', initPanzoom);
    }

    window.addEventListener('keydown', function (e) {
        if (
            (e.ctrlKey || e.metaKey) &&
            (
                e.key === '+' ||
                e.key === '-' ||
                e.key === '=' ||
                e.key === '0' ||
                e.code === 'NumpadAdd' ||
                e.code === 'NumpadSubtract'
            )
        ) {
            e.preventDefault();
        }
    }, { passive: false });

    window.addEventListener('wheel', function (e) {
        if (e.ctrlKey) {
            e.preventDefault();
        }
    }, { passive: false });

    // --- DESTAQUE CRUZADO: tabela <-> planta ---
    (function () {
        const marcador = id => document.querySelector(`#panzoom-target .ponto-marker[data-id="${id}"]`);
        const linha = id => document.querySelector(`.ponto-row[data-id="${id}"]`);

        function destacar(id, ligado) {
            const m = marcador(id), l = linha(id);
            if (m) m.classList.toggle('is-destaque', ligado);
            if (l) l.classList.toggle('table-warning', ligado);
        }

        // Centraliza a planta no marcador, com zoom
        function localizar(id) {
            const m = marcador(id);
            if (!m || !panzoom || m.style.display === 'none') return;
            const escala = Math.max(panzoom.getScale(), 3);
            panzoom.zoom(escala, { animate: false });
            requestAnimationFrame(() => {
                const s = panzoom.getScale();
                const alvo = panzoomTarget.getBoundingClientRect();
                const icone = (m.querySelector('.marker-icone') || m).getBoundingClientRect();
                const mx = (icone.left + icone.width / 2 - alvo.left) / s;
                const my = (icone.top + icone.height / 2 - alvo.top) / s;
                panzoom.pan(viewport.clientWidth / (2 * s) - mx, viewport.clientHeight / (2 * s) - my, { animate: true });
            });
            viewport.scrollIntoView({ behavior: 'smooth', block: 'center' });
            destacar(id, true);
            setTimeout(() => destacar(id, false), 2500);
        }

        document.querySelectorAll('.ponto-row').forEach(l => {
            l.addEventListener('mouseenter', () => destacar(l.dataset.id, true));
            l.addEventListener('mouseleave', () => destacar(l.dataset.id, false));
            l.addEventListener('click', () => localizar(l.dataset.id));
        });
        document.querySelectorAll('#panzoom-target .ponto-marker').forEach(m => {
            m.addEventListener('mouseenter', () => destacar(m.dataset.id, true));
            m.addEventListener('mouseleave', () => destacar(m.dataset.id, false));
            m.addEventListener('click', () => {
                const l = linha(m.dataset.id);
                if (l) l.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });
    })();

    // --- LÓGICA DE FILTRAGEM POR TIPO DE PORTA ---
    document.addEventListener('DOMContentLoaded', function () {
        const checkboxes = document.querySelectorAll('.filtro-tipo-checkbox');
        const btnSelectAll = document.getElementById('btnSelectAll');
        const btnDeselectAll = document.getElementById('btnDeselectAll');

        function aplicarFiltro() {
            // Obtém IDs selecionados como Strings
            const tiposSelecionados = Array.from(checkboxes)
                .filter(cb => cb.checked)
                .map(cb => cb.value);

            // 1. Ocultar/Mostrar Marcadores no SVG
            const marcadores = document.querySelectorAll('.ponto-marker');
            marcadores.forEach(marker => {
                const tipoId = marker.getAttribute('data-tipo-id') || '0';
                if (tiposSelecionados.includes(tipoId)) {
                    marker.style.display = '';
                } else {
                    marker.style.display = 'none';
                }
            });

            // 2. Ocultar/Mostrar Linhas na Tabela e Calcular Totais
            let totalPontos = 0;
            let somaComprimento = 0;

            const pontoRows = document.querySelectorAll('.ponto-row');
            pontoRows.forEach(row => {
                const tipoId = row.getAttribute('data-tipo-id') || '0';
                const tamanho = parseFloat(row.getAttribute('data-tamanho')) || 0;

                if (tiposSelecionados.includes(tipoId)) {
                    row.style.display = '';
                    totalPontos++;
                    somaComprimento += tamanho;
                } else {
                    row.style.display = 'none';
                }
            });

            // 3. Ocultar cabeçalhos de salas que ficaram sem nenhum ponto visível
            const salaHeaders = document.querySelectorAll('.sala-header-row');
            salaHeaders.forEach(header => {
                const salaKey = header.getAttribute('data-sala-key');
                const pontosVisiveisNaSala = document.querySelectorAll(`.ponto-row[data-sala-key="${salaKey}"]:not([style*="display: none"])`);
                
                if (pontosVisiveisNaSala.length > 0) {
                    header.style.display = '';
                } else {
                    header.style.display = 'none';
                }
            });

            // 4. Atualizar Rodapé da Tabela com Totais Filtrados
            const elTotal = document.getElementById('total-pontos-visiveis');
            const elSoma = document.getElementById('soma-comprimento-visivel');

            if (elTotal) elTotal.textContent = totalPontos;
            if (elSoma) {
                elSoma.textContent = somaComprimento.toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + ' m';
            }
        }

        // Eventos
        checkboxes.forEach(cb => cb.addEventListener('change', aplicarFiltro));

        if (btnSelectAll) {
            btnSelectAll.addEventListener('click', () => {
                checkboxes.forEach(cb => cb.checked = true);
                aplicarFiltro();
            });
        }

        if (btnDeselectAll) {
            btnDeselectAll.addEventListener('click', () => {
                checkboxes.forEach(cb => cb.checked = false);
                aplicarFiltro();
            });
        }
    });
</script>
@endsection
