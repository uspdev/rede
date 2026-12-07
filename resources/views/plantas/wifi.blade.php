@extends('main')

@section('content')
<script src="https://unpkg.com/@panzoom/panzoom@4.5.1/dist/panzoom.min.js"></script>
@php
    $publico = $publico ?? false;                       // visualização pública: só leitura
    $embed = $embed ?? false;                           // dentro da página do prédio (todas as plantas empilhadas)
    $urlImagem = $urlImagem ?? route('plantas.show', ['predio' => $planta->predio_id, 'planta' => $planta]);
    $salasPlanta = $salasPlanta ?? \App\Models\Sala::where('planta_id', $planta->id)->whereNotNull('x')->whereNotNull('y')->get();
    $recorte = $planta->estilosRecorte();
    $dadosAps = $aps->map->paraJs()->values();
    $dadosTipos = $tipos->map->paraJs();
    $nomesPlantas = $planta->predio ? $planta->predio->plantas()->pluck('name', 'id') : collect();
@endphp
<style>
    .wf-barra { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 10px; margin-bottom: 8px; font-size: 13px; }
    .wf-barra .sep { width: 1px; align-self: stretch; background: #cbd5e1; }
    .wf-banda .btn.ativo { background: #0d6efd; color: #fff; border-color: #0d6efd; }
    .wf-layout { display: flex; gap: 12px; align-items: stretch; }
    .wf-principal { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    #viewport { position: relative; min-width: 0; height: 78vh; overflow: hidden; border: 1px solid #ccc; background: #fff; border-radius: 6px; }
    #viewport.is-drop { outline: 3px dashed #0d6efd; outline-offset: -3px; }
    .wf-lado { width: 300px; flex: 0 0 300px; display: flex; flex-direction: column; gap: 10px; overflow-y: auto; height: 78vh; }
    .wf-lado .card-body { padding: 10px 12px; }
    .wf-lado h2 { font-size: 13px; font-weight: 700; margin: 0 0 6px; }

    #wf-calor, #wf-paredes { position: absolute; pointer-events: none; }
    /* o mapa fica EMBAIXO da planta (o SVG tem fundo transparente): as linhas ficam nítidas por cima das cores */
    #wf-calor { z-index: 0; }
    #svg-image { position: relative; z-index: 1; }
    #wf-paredes { z-index: 3; image-rendering: pixelated; }
    #wf-salas { position: absolute; inset: 0; z-index: 4; pointer-events: none; }
    #wf-salas .marker-sala { pointer-events: auto; }
    #wf-salas.oculto { display: none; }
    body.wf-publico .wf-ap { cursor: default; }
    body.wf-publico .wf-ap .girar { display: none; }

    /* APs na planta (tamanho constante na tela, qualquer zoom) */
    .wf-ap { position: absolute; z-index: 6; width: 0; height: 0; cursor: grab; touch-action: none; }
    /* símbolo do AP, discreto e centrado exatamente na posição do AP */
    .wf-ap .ponto { position: absolute; left: 0; top: 0; width: 20px; height: 20px; border-radius: 50%;
                    background: rgba(255,255,255,.82); border: 1.5px solid rgba(29,78,216,.55); color: rgba(29,78,216,.85);
                    display: flex; align-items: center; justify-content: center; font-size: 10px;
                    box-shadow: 0 1px 2px rgba(0,0,0,.18); transform: translate(-50%, -50%) scale(var(--wf-inv, 1)); }
    .wf-ap.parede .ponto { border-radius: 4px; }
    .wf-ap.sel .ponto { border-color: #d97706; box-shadow: 0 0 0 2px rgba(250,204,21,.6); }
    /* arrastando: vira um ponto preciso (o pontinho branco é a posição exata) */
    .wf-ap.arrastando .ponto { width: 14px; height: 14px; background: #1d4ed8; border: 2px solid #fff; box-shadow: 0 0 0 1px rgba(15,23,42,.7); }
    .wf-ap.arrastando .ponto i { display: none; }
    .wf-ap.arrastando .ponto::after { content: ""; position: absolute; left: 50%; top: 50%; width: 4px; height: 4px; margin: -2px 0 0 -2px; border-radius: 50%; background: #fff; }
    /* etiqueta à direita do ponto: canal sempre; nome só ao passar o mouse (ou selecionado) */
    .wf-ap .etiqueta { position: absolute; left: 0; top: 0; transform: scale(var(--wf-inv, 1)); transform-origin: 0 0; pointer-events: none; }
    .wf-ap .rotulo { position: absolute; left: 11px; top: 0; transform: translateY(-50%); display: inline-flex; align-items: center; gap: 3px;
                     font: 700 11px/1.35 system-ui, sans-serif; white-space: nowrap; color: #0f172a; }
    .wf-ap .nome { display: none; background: rgba(255,255,255,.95); border: 1px solid rgba(0,0,0,.25); border-radius: 4px; padding: 0 4px; }
    .wf-ap:hover .nome, .wf-ap.sel .nome { display: inline; }
    .wf-ap:hover { z-index: 8; }
    .wf-ap .canal { display: inline-block; padding: 0 4px; border-radius: 3px; color: #fff; font-weight: 700; box-shadow: 0 0 0 1px rgba(255,255,255,.8); }
    /* direção do AP de parede: seta + alça para girar */
    .wf-ap .seta { position: absolute; left: 0; top: 0; width: 0; height: 0; transform: rotate(var(--az)) scale(var(--wf-inv, 1)); pointer-events: none; }
    .wf-ap .seta::before { content: ""; position: absolute; left: -.75px; top: -30px; width: 1.5px; height: 18px; background: rgba(29,78,216,.55); }
    .wf-ap .seta::after { content: ""; position: absolute; left: -4.5px; top: -36px; border: 4.5px solid transparent; border-bottom: 7px solid rgba(29,78,216,.6); border-top: 0; }
    .wf-ap .girar { position: absolute; left: -6px; top: -50px; width: 12px; height: 12px; border-radius: 50%; background: rgba(255,255,255,.85); border: 1.5px solid rgba(29,78,216,.55); cursor: alias; pointer-events: auto; }
    .wf-ap:not(.parede) .seta { display: none; }

    .wf-tip { position: fixed; z-index: 1080; pointer-events: none; background: rgba(15,23,42,.9); color: #fff; font-size: 12px; padding: 4px 8px; border-radius: 4px; opacity: 0; transition: opacity .1s; white-space: nowrap; }
    .wf-lista { list-style: none; margin: 0; padding: 0; }
    .wf-lista li { display: flex; align-items: center; gap: 6px; padding: 4px 6px; border-radius: 5px; font-size: 12.5px; cursor: pointer; }
    .wf-lista li:hover { background: #f1f5f9; }
    .wf-lista li.sel { background: #e0ecff; font-weight: 600; }
    .wf-lista li[draggable=true] { cursor: grab; }
    .wf-lista li small { color: #64748b; margin-left: auto; white-space: nowrap; }
    .wf-legenda { display: flex; flex-direction: column; gap: 3px; font-size: 12px; }
    .wf-escala { position: relative; height: 210px; display: flex; gap: 6px; }
    .wf-escala .barra { width: 16px; border-radius: 3px; border: 1px solid rgba(0,0,0,.2); }
    .wf-escala .marcas, .wf-escala .faixas { position: relative; }
    .wf-escala .marcas { width: 58px; }
    .wf-escala .marca, .wf-escala .faixa { position: absolute; left: 0; transform: translateY(-50%); white-space: nowrap; font-size: 11px; }
    .wf-escala .marca { color: #334155; }
    .wf-escala .faixa { color: #64748b; font-style: italic; }
    .wf-escala .faixa::before { content: "← "; }
    .wf-legenda span.cor { display: inline-block; width: 22px; height: 12px; border-radius: 2px; margin-right: 6px; vertical-align: -2px; border: 1px solid rgba(0,0,0,.15); }
    .wf-conflito { font-size: 12px; padding: 4px 6px; border-radius: 4px; background: #fff7ed; border: 1px solid #fed7aa; margin-bottom: 4px; }
    /* AP iluminado (clicado ou apontado na lista) */
    @keyframes wf-pulso { 0% { box-shadow: 0 0 0 0 rgba(250,204,21,.9); } 100% { box-shadow: 0 0 0 18px rgba(250,204,21,0); } }
    .wf-ap.foco .ponto { animation: wf-pulso 1s ease-out 3; border-color: #d97706; }
    .wf-ap.foco .nome, .wf-ap.realce .nome { display: inline; }
    .wf-ap.realce .ponto { border-color: #d97706; box-shadow: 0 0 0 3px rgba(250,204,21,.7); }
    .wf-ap.foco, .wf-ap.realce { z-index: 9; }
    .wf-toast { position: fixed; right: 20px; bottom: 20px; z-index: 1090; padding: 9px 14px; border-radius: 6px; color: #fff; font-size: 13px; background: #198754; opacity: 0; transform: translateY(10px); transition: opacity .2s, transform .2s; pointer-events: none; }
    .wf-toast.show { opacity: 1; transform: none; }
    .wf-toast.err { background: #dc3545; }

    /* Embutida na página do prédio: só a planta, sem o cabeçalho do site nem a lista lateral.
       Banda, intensidade, contorno e salas ficam na barra da página do prédio. */
    body.wf-embed { background: #fff; overflow: hidden; }
    body.wf-embed #skin_header, body.wf-embed #skin_login_bar, body.wf-embed #menu, body.wf-embed footer,
    body.wf-embed .wf-cabecalho, body.wf-embed .wf-lado, body.wf-embed .wf-comum { display: none !important; }
    body.wf-embed > .container-fluid, body.wf-embed #content { padding: 0 !important; margin: 0 !important; max-width: none !important; }
    body.wf-embed .row { margin: 0 !important; }
    body.wf-embed .wf-barra { margin-bottom: 4px; padding: 3px 8px; }
    body.wf-embed .alert { margin-bottom: 4px; }
</style>
@if($embed)<script>document.body.classList.add('wf-embed');</script>@endif

<div data-foco-alvo>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 wf-cabecalho">
    <div>
        @if($publico)
            <h1 class="h4 mb-0"><i class="fas fa-wifi"></i> Wi-Fi: {{ $planta->predio?->nome }}</h1>
            <small class="text-muted">Cobertura estimada (aproximada) · APs e salas/ambientes</small>
        @else
            <h1 class="h4 mb-0"><i class="fas fa-wifi"></i> Cobertura Wi-Fi: {{ $planta->name }}</h1>
            <small class="text-muted">{{ $planta->predio?->nome }} · estimativa aproximada (modelo de perda com a distância + paredes detectadas na planta)</small>
        @endif
    </div>
    <div class="d-flex gap-2">
        @include('partials.tela-cheia')
        @if($publico)
            @can('admin')
                <a href="{{ route('plantas.wifi', ['planta' => $planta]) }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-pen"></i> Editar APs</a>
            @endcan
            <a href="{{ route('home') }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>
        @else
            <a href="{{ route('wifi.publico', ['predio' => $planta->predio_id, 'planta' => $planta]) }}" class="btn btn-outline-secondary btn-sm" target="_blank" title="Como o público vê esta planta"><i class="fas fa-eye"></i> Visão pública</a>
            <a href="{{ route('plantas.escala', ['planta' => $planta]) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-ruler-combined"></i> Escala</a>
            <a href="{{ route('predios.wifi', ['predio' => $planta->predio_id]) }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>
        @endif
    </div>
</div>

@if($publico && !$embed)
    {{-- abas: todas as plantas do prédio --}}
    <ul class="nav nav-pills mb-2 flex-wrap gap-1">
        @foreach($plantasPredio as $p)
            <li class="nav-item">
                <a class="nav-link py-1 {{ $p->id === $planta->id ? 'active' : '' }}" href="{{ route('wifi.publico', ['predio' => $planta->predio_id, 'planta' => $p]) }}">
                    <i class="fas fa-map"></i> {{ $p->name }}
                </a>
            </li>
        @endforeach
    </ul>
@endif

@if($publico && !$planta->temEscala())
    <div class="alert alert-info py-2"><i class="fas fa-info-circle"></i> A cobertura desta planta ainda não foi calculada (falta definir a escala). Os APs e as salas aparecem normalmente.</div>
@elseif(!$planta->temEscala())
    <div class="alert alert-warning py-2">
        <i class="fas fa-exclamation-triangle"></i> Esta planta ainda não tem escala. Os APs podem ser posicionados, mas a cobertura só é calculada depois que você
        <a href="{{ route('plantas.escala', ['planta' => $planta]) }}">definir a escala</a> (marcar dois pontos e informar a distância em metros).
    </div>
@endif

<div class="wf-barra">
    <span class="wf-comum d-inline-flex align-items-center gap-2"><strong>Banda:</strong>
    <div class="btn-group btn-group-sm wf-banda" role="group">
        <button type="button" class="btn btn-outline-primary" data-banda="5g">5 GHz</button>
        <button type="button" class="btn btn-outline-primary" data-banda="2g">2,4 GHz</button>
    </div></span>
    <span class="sep wf-comum"></span>
    <label class="mb-0 d-inline-flex align-items-center gap-1 wf-comum">Intensidade <input type="range" id="wf-opacidade" min="0.2" max="1" step="0.05" value="0.8"></label>
    <label class="mb-0 d-inline-flex align-items-center gap-1 wf-comum" title="Até que sinal o mapa é colorido; a linha marca essa borda">Contorno em
        <select id="wf-limite" class="form-select form-select-sm" style="width: auto;">
            <option value="-50">−50 dBm (amarelo)</option>
            <option value="-60">−60 dBm (verde)</option>
            <option value="-67">−67 dBm (voz e vídeo)</option>
            <option value="-75">−75 dBm (navegação)</option>
            <option value="-85">−85 dBm (limite)</option>
        </select>
    </label>
    <label class="mb-0 d-inline-flex align-items-center gap-1 wf-comum"><input type="checkbox" id="wf-ver-salas" checked> Nomes das salas</label>
    <label class="mb-0 d-inline-flex align-items-center gap-1" @if($publico) style="display: none !important;" @endif><input type="checkbox" id="wf-ver-paredes"> Ver paredes detectadas</label>
    <span class="sep wf-comum"></span>
    @if($embed)<span class="text-muted small">Ctrl + roda do mouse: zoom · arraste para mover</span>@endif
    <button type="button" class="btn btn-light btn-sm" id="btnZoomIn">+</button>
    <button type="button" class="btn btn-light btn-sm" id="btnZoomOut">−</button>
    <button type="button" class="btn btn-light btn-sm" id="btnZoomReset">Zoom</button>
    <span class="ms-auto text-muted" id="wf-status"></span>
</div>

<div class="wf-layout">
    <div class="wf-principal">
    <div id="viewport" data-foco-altura>
        <div id="panzoom-target" style="position: relative; width: 100%; transform-origin: 0 0; cursor: grab; --escala-marcadores: {{ $planta->escala_marcadores ?? 1 }};">
            <div class="planta-moldura" style="{{ $recorte['moldura'] }}">
                <div class="planta-camada" id="wf-camada" style="{{ $recorte['camada'] }}">
                    <img id="svg-image" src="{{ $urlImagem }}"
                         style="width: 100%; height: {{ $planta->recorteValido() ? '100%' : 'auto' }}; display: block; user-select: none;" draggable="false" alt="{{ $planta->name }}">
                    <canvas id="wf-calor"></canvas>
                    <canvas id="wf-paredes" style="display: none;"></canvas>
                    <div id="wf-salas">@include('salas.partials.markers', ['salas' => $salasPlanta])</div>
                    <div id="wf-aps"></div>
                </div>
            </div>
        </div>
    </div>

    </div>
    <div class="wf-lado" data-foco-altura>
        <div class="card" id="wf-editor" style="display: none;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h2 class="mb-0" id="ed-titulo">AP</h2>
                    <a href="#" class="small" id="ed-editar" title="Cadastro completo do AP (cabeamento, tipo...)">cadastro</a>
                </div>
                <div class="small text-muted mb-2" id="ed-tipo"></div>
                <div class="mb-2">
                    @foreach(\App\Models\Ap::MONTAGENS as $valor => $rotulo)
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="ed-montagem" id="ed-montagem-{{ $valor }}" value="{{ $valor }}">
                            <label class="form-check-label small" for="ed-montagem-{{ $valor }}">{{ $rotulo }}</label>
                        </div>
                    @endforeach
                </div>
                <div class="mb-2" id="ed-grupo-azimute">
                    <label class="small fw-bold mb-1 d-block">Virado para <span class="text-muted fw-normal">(<span id="ed-azimute-valor"></span>°)</span></label>
                    <input type="hidden" id="ed-azimute">
                    <div class="text-center">@include('partials.seletor-azimute', ['input' => 'ed-azimute'])</div>
                    <div class="form-text mt-0">Clique/arraste na bússola ou na bolinha da seta, na planta.</div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="small fw-bold mb-0" for="ed-canal-5g">Canal 5 GHz</label>
                        <select class="form-select form-select-sm" id="ed-canal-5g">
                            <option value="">—</option>
                            <option value="0">Automático</option>
                            @foreach(\App\Models\TipoAp::CANAIS_5G as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold mb-0" for="ed-largura-5g">Largura 5 GHz</label>
                        <select class="form-select form-select-sm" id="ed-largura-5g">
                            <option value="">—</option>
                            @foreach(\App\Models\TipoAp::LARGURAS_5G as $l)<option value="{{ $l }}">{{ $l }} MHz</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold mb-0" for="ed-canal-2g">Canal 2,4 GHz</label>
                        <select class="form-select form-select-sm" id="ed-canal-2g">
                            <option value="">—</option>
                            <option value="0">Automático</option>
                            @foreach(\App\Models\TipoAp::CANAIS_2G as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold mb-0" for="ed-largura-2g">Largura 2,4 GHz</label>
                        <select class="form-select form-select-sm" id="ed-largura-2g">
                            <option value="">—</option>
                            @foreach(\App\Models\TipoAp::LARGURAS_2G as $l)<option value="{{ $l }}">{{ $l }} MHz</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold mb-0" for="ed-potencia">Potência</label>
                        <select class="form-select form-select-sm" id="ed-potencia">
                            @foreach(\App\Models\Ap::AJUSTES_POTENCIA as $valor => $rotulo)<option value="{{ $valor }}">{{ $rotulo }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold mb-0" for="ed-altura">Altura (m)</label>
                        <input type="number" step="0.1" min="0.3" max="20" class="form-control form-control-sm" id="ed-altura">
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-danger btn-sm" id="ed-remover" title="Tira o AP desta planta (o cadastro continua)">Tirar da planta</button>
                    <span class="ms-auto small text-muted" id="ed-salvo"></span>
                    <button type="button" class="btn btn-secondary btn-sm" id="ed-fechar">Fechar</button>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2>{{ $publico ? 'APs nesta planta' : 'APs do prédio' }} <span class="badge bg-secondary" id="wf-total"></span></h2>
                @unless($publico)<div class="small text-muted mb-1">Arraste um AP da lista para a planta. Clique num AP para ajustar.</div>@endunless
                <ul class="wf-lista" id="wf-lista"></ul>
                <div class="small text-muted" id="wf-lista-vazia" style="display: none;">
                    @if($publico) Nenhum AP nesta planta. @else Nenhum AP cadastrado. <a href="{{ route('aps.create', ['predio' => $planta->predio_id]) }}">Cadastrar AP</a> @endif
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2>Sinal estimado (<span class="banda-nome">5 GHz</span>)</h2>
                <div class="wf-legenda" id="wf-legenda"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2>Canais (<span class="banda-nome">5 GHz</span>)</h2>
                <div id="wf-conflitos" class="small"></div>
            </div>
        </div>

        <div class="card" @if($publico) style="display: none;" @endif>
            <div class="card-body">
                <h2>Paredes e propagação</h2>
                <div class="small text-muted mb-2">Padrão: alvenaria/bloco comum. Ajuste se a planta tiver paredes mais leves (drywall ~3/5 dB) ou mais pesadas (concreto ~12/18 dB).</div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="small fw-bold mb-0" for="cf-parede-2g">Parede 2,4 GHz</label>
                        <div class="input-group input-group-sm"><input type="number" step="0.5" min="0" max="40" class="form-control" id="cf-parede-2g"><span class="input-group-text">dB</span></div>
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold mb-0" for="cf-parede-5g">Parede 5 GHz</label>
                        <div class="input-group input-group-sm"><input type="number" step="0.5" min="0" max="40" class="form-control" id="cf-parede-5g"><span class="input-group-text">dB</span></div>
                    </div>
                    <div class="col-12">
                        <label class="small fw-bold mb-0" for="cf-limiar">Detecção de paredes: <span id="cf-limiar-valor"></span></label>
                        <input type="range" class="form-range" id="cf-limiar" min="20" max="250" step="5">
                        <div class="form-text mt-0">Mais alto = traços mais claros também contam. Use "Ver paredes detectadas" para conferir.</div>
                    </div>
                    <div class="col-12">
                        <label class="small fw-bold mb-0" for="cf-minimo">Ignorar traços soltos menores que: <span id="cf-minimo-valor"></span> m</label>
                        <input type="range" class="form-range" id="cf-minimo" min="0" max="3" step="0.1">
                        <div class="form-text mt-0">Tira texto, números e símbolos da detecção. Aumente se aparecerem "paredes" em letreiros.</div>
                    </div>
                    <div class="col-12">
                        <label class="small fw-bold mb-0" for="cf-cliente">Perdas do cliente e margem: <span id="cf-cliente-valor"></span> dB</label>
                        <input type="range" class="form-range" id="cf-cliente" min="0" max="20" step="1">
                        <div class="form-text mt-0">Antena do celular/notebook, corpo da pessoa e folga de projeto. 0 = otimista (potência máxima chegando inteira).</div>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="cf-dentro">
                            <label class="form-check-label small fw-bold" for="cf-dentro">Só dentro do prédio</label>
                        </div>
                        <div class="form-text mt-0">Não pinta a área externa (descoberta pelas paredes do contorno). Desliga sozinho se o contorno tiver aberturas grandes.</div>
                    </div>
                    <div class="col-12">
                        <label class="small fw-bold mb-0" for="cf-expoente">Perda com a distância (expoente): <span id="cf-expoente-valor"></span></label>
                        <input type="range" class="form-range" id="cf-expoente" min="1.6" max="4" step="0.1">
                        <div class="form-text mt-0">2,0 = espaço livre; 2,2 escritório; 3+ ambientes muito ocupados.</div>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-2">
                    <button type="button" class="btn btn-primary btn-sm" id="cf-salvar">Salvar ajustes</button>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
<div class="wf-tip" id="wf-tip"></div>
<div class="wf-toast" id="wf-toast"></div>
@endsection

@section('javascripts_bottom')
<script>
(function () {
    // ===================== Dados =====================
    const PLANTA_ID = @json($planta->id);
    const PUBLICO = @json($publico);
    const EMBED = @json($embed);
    if (PUBLICO) document.body.classList.add('wf-publico');
    const VB = @json($viewBox);
    const ESCALA = @json($planta->escala_m_por_unidade);     // metros por unidade do desenho (null = sem escala)
    const RECORTE = @json($planta->recorteValido());
    const TIPOS = @json($dadosTipos);
    const APS = @json($dadosAps);
    const NOMES_PLANTAS = @json($nomesPlantas);
    let CFG = @json($config);
    const URL_AP = @json(url('/aps'));
    const URL_EDITAR = @json(url('/aps'));
    const URL_CONFIG = @json(route('plantas.wifi.config', ['planta' => $planta]));
    const URL_IMAGEM = document.getElementById('svg-image').src;
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const ALTURA_CLIENTE = 1.0;   // m: altura típica de notebook/celular
    const RAIO_MAX = 45;          // m: além disso o AP não conta (dentro de prédio)
    const SINAL_MINIMO = -85;     // dBm: abaixo disso, sem cobertura útil
    const LIMIAR_CANAL = -82;     // dBm: APs no mesmo canal que se escutam acima disso disputam o ar
    // Escala de cores do sinal (dBm)
    const CORES = [
        { dbm: -20,  cor: [220, 38, 38] },
        { dbm: -32,  cor: [244, 114, 54] },
        { dbm: -42,  cor: [240, 205, 70] },
        { dbm: -52,  cor: [196, 222, 80] },
        { dbm: -62,  cor: [74, 200, 84] },
        { dbm: -74,  cor: [45, 196, 170] },
        { dbm: -86,  cor: [56, 132, 222] },
        { dbm: -100, cor: [48, 72, 190] },
    ];
    const FAIXAS = [   // leitura prática do sinal, para a legenda
        [-50, 'excelente'], [-65, 'bom (voz e vídeo)'], [-75, 'só navegação'], [-85, 'fraco/sem sinal'],
    ];

    const $ = id => document.getElementById(id);
    const viewport = $('viewport'), alvo = $('panzoom-target'), img = $('svg-image');
    const camada = $('wf-camada'), canvasCalor = $('wf-calor'), canvasParedes = $('wf-paredes');
    const marcasAps = $('wf-aps');
    let panzoom, banda = '5g', selecionado = null;
    try { banda = localStorage.getItem('wf-banda') || '5g'; } catch (e) {}

    function toast(msg, erro) {
        const t = $('wf-toast');
        t.textContent = msg;
        t.className = 'wf-toast show' + (erro ? ' err' : '');
        clearTimeout(toast._t);
        toast._t = setTimeout(() => t.className = 'wf-toast', 2400);
    }

    // ===================== Geometria (metros) =====================
    const temEscala = ESCALA > 0;
    const WM = temEscala ? VB[2] * ESCALA : 0;   // largura da planta inteira em metros
    const HM = temEscala ? VB[3] * ESCALA : 0;
    // região calculada: o recorte salvo ou a planta inteira (em metros e em %)
    const REG_PCT = RECORTE || { x: 0, y: 0, w: 100, h: 100 };
    const REG = { x0: REG_PCT.x / 100 * WM, y0: REG_PCT.y / 100 * HM, w: REG_PCT.w / 100 * WM, h: REG_PCT.h / 100 * HM };
    [canvasCalor, canvasParedes].forEach(c => Object.assign(c.style, {
        left: REG_PCT.x + '%', top: REG_PCT.y + '%', width: REG_PCT.w + '%', height: REG_PCT.h + '%',
    }));

    // ===================== Modelo de propagação (mesmo código na página e no worker) =====================
    const NUCLEO = `
        function freqMHz(banda, canal) {
            if (banda === '2g') return canal ? 2407 + 5 * canal : 2437;
            return canal ? 5000 + 5 * canal : 5500;
        }
        // perda no espaço livre a 1 m: 20·log10(f[MHz]) − 27,55
        function perda1m(f) { return 20 * Math.log10(f) - 27.55; }
        // Conta paredes atravessadas entre A e B (em pixels da máscara). Bordas próximas (< gap) são a mesma parede.
        function contarParedes(m, ax, ay, bx, by, gap, pular) {
            const dx = bx - ax, dy = by - ay, dist = Math.hypot(dx, dy);
            const n = Math.ceil(dist / 1.5);
            if (n < 1) return 0;
            const sx = dx / n, sy = dy / n, passo = dist / n;
            let x = ax, y = ay, paredes = 0, dentro = false, fim = -1e9;
            for (let i = 0; i <= n; i++, x += sx, y += sy) {
                const t = i * passo;
                if (t < pular) continue;
                const xi = x | 0, yi = y | 0;
                const w = (xi >= 0 && yi >= 0 && xi < m.w && yi < m.h) ? m.d[yi * m.w + xi] : 0;
                if (w) { if (!dentro) { if (t - fim > gap) paredes++; dentro = true; } }
                else if (dentro) { dentro = false; fim = t; }
            }
            return paredes;
        }
        // Sinal (dBm) do AP no ponto (xm, ym), em metros da planta
        function sinal(ap, xm, ym, m, P) {
            const dx = xm - ap.xm, dy = ym - ap.ym;
            const d2 = Math.hypot(dx, dy);
            if (d2 > P.raio) return { rssi: -200, paredes: 0, dist: d2 };
            const d3 = Math.max(1, Math.hypot(d2, ap.altura - P.alturaCliente));
            let ajuste = 0;
            if (ap.parede && d2 > 0.05) {
                // AP na parede: perde até "traseira" dB para trás (diagrama de azimute em cardioide)
                const ang = Math.atan2(dx, -dy);           // 0 = topo da planta, sentido horário
                ajuste = -ap.traseira * (1 - Math.cos(ang - ap.az)) / 2;
            }
            const semParedes = ap.eirp + ajuste - (ap.pl1 + 10 * P.n * Math.log10(d3));
            if (semParedes < -110) return { rssi: semParedes, paredes: 0, dist: d2 };
            let paredes = 0;
            if (m) {
                paredes = contarParedes(m, (ap.xm - m.x0) / m.mpp, (ap.ym - m.y0) / m.mpp, (xm - m.x0) / m.mpp, (ym - m.y0) / m.mpp,
                                        0.4 / m.mpp, 0.3 / m.mpp);
            }
            return { rssi: semParedes - Math.min(paredes, 12) * ap.perdaParede, paredes, dist: d2 };
        }
    `;
    const { sinal, freqMHz, perda1m } = new Function(NUCLEO + '; return { sinal, freqMHz, perda1m };')();

    // Worker: calcula o mapa de cada AP (com cache por AP)
    const CODIGO_WORKER = NUCLEO + `
        let mascara = null, versaoMascara = 0;
        const cache = new Map();
        onmessage = (e) => {
            const msg = e.data;
            if (msg.tipo === 'mascara') { mascara = msg.mascara; versaoMascara++; cache.clear(); return; }
            if (msg.tipo !== 'calcular') return;
            const { grade: G, aps, P } = msg;
            const total = G.gw * G.gh;
            const melhor = new Float32Array(total).fill(-200);
            const dono = new Int16Array(total).fill(-1);
            const vivos = new Set();
            aps.forEach((ap, idx) => {
                const chave = JSON.stringify([ap, P, G, versaoMascara]);
                vivos.add(chave);
                let r = cache.get(chave);
                if (!r) {
                    r = new Float32Array(total);
                    for (let j = 0; j < G.gh; j++) {
                        const ym = G.y0 + (j + 0.5) * G.cel;
                        for (let i = 0; i < G.gw; i++) {
                            r[j * G.gw + i] = sinal(ap, G.x0 + (i + 0.5) * G.cel, ym, mascara, P).rssi;
                        }
                    }
                    cache.set(chave, r);
                }
                for (let k = 0; k < total; k++) if (r[k] > melhor[k]) { melhor[k] = r[k]; dono[k] = idx; }
            });
            for (const k of [...cache.keys()]) if (!vivos.has(k)) cache.delete(k);
            postMessage({ tipo: 'resultado', id: msg.id, melhor, dono }, [melhor.buffer, dono.buffer]);
        };
    `;
    const worker = new Worker(URL.createObjectURL(new Blob([CODIGO_WORKER], { type: 'text/javascript' })));

    // ===================== Máscara de paredes =====================
    let mascara = null;            // { d: Uint8Array, w, h, mpp, x0, y0 }
    let imagemPlanta = null;
    function carregarImagem() {
        return new Promise((ok, erro) => {
            const im = new Image();
            im.onload = () => ok(im);
            im.onerror = erro;
            im.src = URL_IMAGEM;
        });
    }
    // Paredes = linhas escuras e compridas da planta.
    //  1) desenha a planta a ~5 cm/pixel e marca todo traço escuro (o canal mais claro decide:
    //     linhas coloridas — cotas, divisões, anotações — não contam);
    //  2) descarta peças pequenas e soltas (texto, números, símbolos, pontilhados): uma parede é
    //     uma linha comprida e conectada. As duas linhas de uma parede viram uma só na contagem.
    function construirMascara() {
        const mpp = Math.max(0.05, REG.w / 3000, REG.h / 3000);
        const w = Math.max(1, Math.round(REG.w / mpp)), h = Math.max(1, Math.round(REG.h / mpp));
        const c = document.createElement('canvas');
        c.width = w; c.height = h;
        const ctx = c.getContext('2d', { willReadFrequently: true });
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, w, h);
        const s = 1 / mpp;
        ctx.drawImage(imagemPlanta, -REG.x0 * s, -REG.y0 * s, WM * s, HM * s);
        const px = ctx.getImageData(0, 0, w, h).data;
        const d = new Uint8Array(w * h);
        for (let i = 0; i < w * h; i++) {
            d[i] = Math.max(px[i * 4], px[i * 4 + 1], px[i * 4 + 2]) < CFG.limiar ? 1 : 0;
        }
        removerPecasPequenas(d, w, h, Math.round((+CFG.tamanho_minimo || 0) / mpp));
        mascara = { d, w, h, mpp, x0: REG.x0, y0: REG.y0 };
        externo = calcularAreaExterna(d, w, h, Math.round(0.6 / mpp));
        worker.postMessage({ tipo: 'mascara', mascara });
        desenharParedes();
    }
    // Área fora do prédio: tudo que se alcança a partir da borda do desenho sem atravessar parede.
    // As paredes são engrossadas (~0,6 m) para "fechar" portas e janelas. Se o contorno do prédio
    // tiver uma abertura grande e o externo "vazar" para dentro (quase tudo externo), desiste.
    let externo = null;
    function calcularAreaExterna(d, w, h, r) {
        // engrossa as paredes: dilatação quadrada separável (contagem em janela deslizante)
        const tmp = new Uint8Array(w * h), grossa = new Uint8Array(w * h);
        for (let y = 0; y < h; y++) {
            let n = 0;
            for (let x = -r; x < w; x++) {
                const entra = x + r, sai = x - r - 1;
                if (entra < w && d[y * w + entra]) n++;
                if (sai >= 0 && d[y * w + sai]) n--;
                if (x >= 0) tmp[y * w + x] = n > 0 ? 1 : 0;
            }
        }
        for (let x = 0; x < w; x++) {
            let n = 0;
            for (let y = -r; y < h; y++) {
                const entra = y + r, sai = y - r - 1;
                if (entra < h && tmp[entra * w + x]) n++;
                if (sai >= 0 && tmp[sai * w + x]) n--;
                if (y >= 0) grossa[y * w + x] = n > 0 ? 1 : 0;
            }
        }
        // inundação a partir da borda
        const ext = new Uint8Array(w * h), pilha = new Int32Array(w * h);
        let topo = 0, total = 0;
        const semear = k => { if (!grossa[k] && !ext[k]) { ext[k] = 1; pilha[topo++] = k; } };
        for (let x = 0; x < w; x++) { semear(x); semear((h - 1) * w + x); }
        for (let y = 0; y < h; y++) { semear(y * w); semear(y * w + w - 1); }
        while (topo) {
            const k = pilha[--topo];
            total++;
            const x = k % w, y = (k / w) | 0;
            if (x > 0) semear(k - 1);
            if (x < w - 1) semear(k + 1);
            if (y > 0) semear(k - w);
            if (y < h - 1) semear(k + w);
        }
        if (total > 0.85 * w * h) return null;   // vazou: não dá para saber o que é dentro
        return ext;
    }

    // Componentes conectados (vizinhança de 8): apaga os que cabem numa caixa menor que "minimo" px
    function removerPecasPequenas(d, w, h, minimo) {
        if (minimo < 2) return;
        const visto = new Uint8Array(w * h);
        const pilha = new Int32Array(w * h);
        const membros = new Int32Array(w * h);
        for (let ini = 0; ini < w * h; ini++) {
            if (!d[ini] || visto[ini]) continue;
            let topo = 0, n = 0, x0 = w, x1 = 0, y0 = h, y1 = 0;
            pilha[topo++] = ini; visto[ini] = 1;
            while (topo) {
                const k = pilha[--topo];
                membros[n++] = k;
                const x = k % w, y = (k / w) | 0;
                if (x < x0) x0 = x; if (x > x1) x1 = x; if (y < y0) y0 = y; if (y > y1) y1 = y;
                for (let dy = -1; dy <= 1; dy++) {
                    const yy = y + dy;
                    if (yy < 0 || yy >= h) continue;
                    for (let dx = -1; dx <= 1; dx++) {
                        const xx = x + dx;
                        if (xx < 0 || xx >= w) continue;
                        const v = yy * w + xx;
                        if (d[v] && !visto[v]) { visto[v] = 1; pilha[topo++] = v; }
                    }
                }
            }
            if (Math.max(x1 - x0, y1 - y0) < minimo) for (let m = 0; m < n; m++) d[membros[m]] = 0;
        }
    }
    function desenharParedes() {
        if (!mascara || !$('wf-ver-paredes').checked) { canvasParedes.style.display = 'none'; return; }
        canvasParedes.width = mascara.w; canvasParedes.height = mascara.h;
        const ctx = canvasParedes.getContext('2d');
        const im = ctx.createImageData(mascara.w, mascara.h);
        for (let i = 0; i < mascara.d.length; i++) {
            if (mascara.d[i]) { im.data[i * 4] = 236; im.data[i * 4 + 1] = 72; im.data[i * 4 + 2] = 153; im.data[i * 4 + 3] = 255; }
        }
        ctx.putImageData(im, 0, 0);
        canvasParedes.style.display = '';
    }

    // ===================== Cálculo e pintura do mapa de calor =====================
    function apFisico(ap) {
        const t = TIPOS[ap.tipo] && TIPOS[ap.tipo][banda];
        if (!t) return null;
        const canal = banda === '2g' ? ap.canal_2g : ap.canal_5g;
        return {
            xm: ap.x / 100 * WM, ym: ap.y / 100 * HM,
            altura: +ap.altura || 2.8, parede: ap.montagem === 'parede',
            az: (+ap.azimute || 0) * Math.PI / 180,
            eirp: t.potencia + t.ganho + (+ap.ajuste || 0) - (+CFG.perda_cliente || 0),
            traseira: t.traseira,
            pl1: perda1m(freqMHz(banda, canal)),
            perdaParede: banda === '2g' ? +CFG.parede_2g : +CFG.parede_5g,
        };
    }
    const apsNaPlanta = () => APS.filter(a => a.planta === PLANTA_ID && a.x !== null && a.y !== null);
    const parametros = () => ({ n: +CFG.expoente, raio: RAIO_MAX, alturaCliente: ALTURA_CLIENTE });

    let grade = null, pedido = 0;
    function prepararGrade() {
        const cel = Math.max(0.25, Math.sqrt((REG.w * REG.h) / 80000));
        grade = { x0: REG.x0, y0: REG.y0, cel, gw: Math.max(1, Math.ceil(REG.w / cel)), gh: Math.max(1, Math.ceil(REG.h / cel)) };
        // a imagem final é desenhada ~3x maior que a grade, interpolando o sinal (bordas suaves)
        grade.ow = Math.min(grade.gw * 3, 2400);
        grade.oh = Math.max(1, Math.round(grade.ow * grade.gh / grade.gw));
        canvasCalor.width = grade.ow; canvasCalor.height = grade.oh;
    }
    let tCalc = null;
    function recalcular() {
        if (!temEscala || !grade || !mascara) return;
        clearTimeout(tCalc);
        tCalc = setTimeout(() => {
            const lista = apsNaPlanta().map(apFisico).filter(Boolean);
            $('wf-status').textContent = lista.length ? 'Calculando…' : 'Arraste um AP para a planta.';
            worker.postMessage({ tipo: 'calcular', id: ++pedido, grade, aps: lista, P: parametros() });
        }, 60);
    }
    worker.onmessage = (e) => {
        const r = e.data;
        if (r.tipo !== 'resultado' || r.id !== pedido) return;
        // desfoque largo (~2 m): sombras das paredes viram atenuação suave e cada AP fica "circular"
        ultimoSinal = desfocar(r.melhor, grade.gw, grade.gh, Math.max(1, Math.round(2 / grade.cel)));
        pintar();
        atualizarConflitos();
    };

    // Até onde o mapa é colorido: dentro do contorno, cores; fora, branco (corte seco)
    // padrão −67 dBm (bom para voz e vídeo); a escolha de cada pessoa fica no navegador
    let limite = -67;
    try { limite = Number(localStorage.getItem('wf-contorno') || -67); } catch (e) {}
    let ultimoSinal = null;
    const COR_CONTORNO = [120, 53, 15];   // marrom escuro
    function pintar() {
        if (!ultimoSinal || !grade) return;
        const sinal = ultimoSinal;
        const ctx = canvasCalor.getContext('2d');
        const { gw, gh, ow, oh } = grade;
        // 1) sinal de cada pixel da imagem, interpolado (bilinear) entre as 4 células vizinhas da grade
        const val = new Float32Array(ow * oh);
        for (let v = 0; v < oh; v++) {
            const gy = Math.min(gh - 1, Math.max(0, (v + 0.5) / oh * gh - 0.5));
            const y0 = gy | 0, y1 = Math.min(gh - 1, y0 + 1), fy = gy - y0;
            for (let u = 0; u < ow; u++) {
                const gx = Math.min(gw - 1, Math.max(0, (u + 0.5) / ow * gw - 0.5));
                const x0 = gx | 0, x1 = Math.min(gw - 1, x0 + 1), fx = gx - x0;
                const a = sinal[y0 * gw + x0], b = sinal[y0 * gw + x1], c = sinal[y1 * gw + x0], d = sinal[y1 * gw + x1];
                val[v * ow + u] = (a * (1 - fx) + b * fx) * (1 - fy) + (c * (1 - fx) + d * fx) * fy;
            }
        }
        // 2) cores dentro do limite; linha de contorno na borda; fora, transparente (fundo branco)
        const im = ctx.createImageData(ow, oh);
        // linha com ~2 px na tela no enquadramento inicial (no mínimo 2 px da imagem)
        const espessura = Math.max(2, Math.round(ow / Math.max(1, viewport.clientWidth) * 2));
        // fora do prédio (opcional): conta como "sem cobertura" e ganha contorno na fachada
        const ext = CFG.so_dentro && externo && mascara ? externo : null;
        if (ext) {
            for (let v = 0; v < oh; v++) {
                const my = Math.min(mascara.h - 1, (v / oh * mascara.h) | 0);
                for (let u = 0; u < ow; u++) {
                    if (ext[my * mascara.w + Math.min(mascara.w - 1, (u / ow * mascara.w) | 0)]) val[v * ow + u] = -200;
                }
            }
        }
        const fora = (u, v) => u < 0 || v < 0 || u >= ow || v >= oh || val[v * ow + u] < limite;
        let dentro = 0;
        for (let v = 0; v < oh; v++) {
            for (let u = 0; u < ow; u++) {
                const k = v * ow + u;
                if (val[k] < limite) continue;
                dentro++;
                let borda = false;
                for (let d = 1; d <= espessura && !borda; d++) {
                    borda = fora(u - d, v) || fora(u + d, v) || fora(u, v - d) || fora(u, v + d);
                }
                const cor = borda ? COR_CONTORNO : corDoSinal(val[k]);
                const p = k * 4;
                im.data[p] = cor[0]; im.data[p + 1] = cor[1]; im.data[p + 2] = cor[2]; im.data[p + 3] = 255;
            }
        }
        ctx.putImageData(im, 0, 0);
        const n = apsNaPlanta().length;
        const rotulo = $('wf-limite').selectedOptions[0]?.textContent || '';
        $('wf-status').textContent = n ? `${n} AP(s) · ${Math.round(dentro / val.length * 100)}% da área dentro do contorno (${rotulo})` : 'Arraste um AP para a planta.';
    }
    // Desfoque aproximadamente gaussiano: 3 passadas de média móvel na horizontal e na vertical
    function desfocar(entrada, w, h, raio) {
        let a = Float32Array.from(entrada, v => Math.max(v, -110));
        let b = new Float32Array(a.length);
        const passada = (src, dst, horizontal) => {
            const linhas = horizontal ? h : w, comp = horizontal ? w : h;
            for (let l = 0; l < linhas; l++) {
                const idx = k => horizontal ? l * w + k : k * w + l;
                let soma = 0, n = 0;
                for (let k = -raio; k <= raio; k++) if (k >= 0 && k < comp) { soma += src[idx(k)]; n++; }
                for (let k = 0; k < comp; k++) {
                    dst[idx(k)] = soma / n;
                    const sai = k - raio, entra = k + raio + 1;
                    if (sai >= 0) { soma -= src[idx(sai)]; n--; }
                    if (entra < comp) { soma += src[idx(entra)]; n++; }
                }
            }
        };
        for (let i = 0; i < 3; i++) {
            passada(a, b, true); passada(b, a, false);
        }
        return a;
    }
    function corDoSinal(v) {
        if (v >= CORES[0].dbm) return CORES[0].cor;
        for (let i = 0; i < CORES.length - 1; i++) {
            const a = CORES[i], b = CORES[i + 1];
            if (v <= a.dbm && v >= b.dbm) {
                const f = (a.dbm - v) / (a.dbm - b.dbm);
                return a.cor.map((c, k) => Math.round(c + (b.cor[k] - c) * f));
            }
        }
        return CORES[CORES.length - 1].cor;
    }

    // ===================== Canais: APs no mesmo canal que se escutam =====================
    const largura = ap => (banda === '2g' ? ap.largura_2g : ap.largura_5g) || 20;
    // faixa ocupada [início, fim] em MHz, considerando a largura do canal
    function faixaMHz(canal, larg) {
        if (banda === '2g') {
            // 22 MHz por canal; em 40 MHz o secundário fica acima nos canais 1-7 e abaixo nos 8-13
            const f = 2407 + 5 * canal;
            if (larg >= 40) return canal <= 7 ? [f - 11, f + 31] : [f - 31, f + 11];
            return [f - 11, f + 11];
        }
        // 5 GHz: canais agrupados em blocos alinhados (36-40, 36-48, 36-64, 100-128, 149-161...)
        const base = canal >= 149 ? 149 : 36;
        const n = larg / 20;
        const inicio = base + Math.floor((canal - base) / 4 / n) * n * 4;
        const f0 = 5000 + 5 * inicio - 10;
        return [f0, f0 + larg];
    }
    const sobrepoe = (a, ca, b, cb) => {
        const [i1, f1] = faixaMHz(ca, largura(a)), [i2, f2] = faixaMHz(cb, largura(b));
        return i1 < f2 && i2 < f1;
    };
    function atualizarConflitos() {
        const box = $('wf-conflitos');
        const lista = apsNaPlanta();
        const semCanal = lista.filter(a => (banda === '2g' ? a.canal_2g : a.canal_5g) == null);
        const linhas = [];
        for (let i = 0; i < lista.length; i++) {
            for (let j = i + 1; j < lista.length; j++) {
                const a = lista[i], b = lista[j];
                const ca = banda === '2g' ? a.canal_2g : a.canal_5g, cb = banda === '2g' ? b.canal_2g : b.canal_5g;
                if (!ca || !cb || !sobrepoe(a, ca, b, cb) || !temEscala) continue;
                const fa = apFisico(a), fb = apFisico(b);
                const s = Math.max(sinal(fa, fb.xm, fb.ym, mascara, parametros()).rssi, sinal(fb, fa.xm, fa.ym, mascara, parametros()).rssi);
                if (s >= LIMIAR_CANAL) linhas.push({ a, b, ca, cb, s });
            }
        }
        box.innerHTML = '';
        if (!lista.length) { box.textContent = 'Nenhum AP nesta planta.'; return; }
        if (!linhas.length) {
            box.innerHTML = '<span class="text-success"><i class="fas fa-check"></i> Nenhum par de APs que se escutam no mesmo canal.</span>';
        }
        linhas.sort((x, y) => y.s - x.s).forEach(l => {
            const d = document.createElement('div');
            d.className = 'wf-conflito';
            d.textContent = `${l.a.nome} (${textoCanal(l.a)}) ↔ ${l.b.nome} (${textoCanal(l.b)}): se escutam a ${Math.round(l.s)} dBm`;
            box.appendChild(d);
        });
        if (semCanal.length) {
            const d = document.createElement('div');
            d.className = 'text-muted mt-1';
            d.textContent = `Sem canal definido: ${semCanal.map(a => a.nome).join(', ')}`;
            box.appendChild(d);
        }
    }

    // ===================== APs na planta =====================
    const corCanal = c => c ? `hsl(${(c * 47) % 360} 70% 38%)` : (c === 0 ? '#0f766e' : '#64748b');
    // texto do canal: 0 = automático (escolhido pelo AP), null = não definido
    function textoCanal(ap) {
        const c = banda === '2g' ? ap.canal_2g : ap.canal_5g;
        const l = banda === '2g' ? ap.largura_2g : ap.largura_5g;
        const t = c ? `ch ${c}` : (c === 0 ? 'ch auto' : '');
        return t && l ? `${t} · ${l} MHz` : t;
    }
    function desenharAps() {
        marcasAps.innerHTML = '';
        apsNaPlanta().forEach(ap => {
            const el = document.createElement('div');
            el.className = 'wf-ap' + (ap.montagem === 'parede' ? ' parede' : '') + (selecionado === ap.id ? ' sel' : '');
            el.dataset.id = ap.id;
            el.style.left = ap.x + '%';
            el.style.top = ap.y + '%';
            el.style.setProperty('--az', (ap.azimute || 0) + 'deg');
            const canal = banda === '2g' ? ap.canal_2g : ap.canal_5g;
            el.innerHTML = `<div class="seta"><span class="girar" title="Arraste para girar"></span></div>
                <div class="ponto"><i class="fas fa-wifi"></i></div>
                <div class="etiqueta"><div class="rotulo"><span class="nome"></span></div></div>`;
            const rot = el.querySelector('.rotulo');
            rot.querySelector('.nome').textContent = ap.nome;
            const ch = document.createElement('span');
            ch.className = 'canal';
            ch.style.background = corCanal(canal);
            ch.textContent = textoCanal(ap) || 'sem canal';
            rot.appendChild(ch);
            marcasAps.appendChild(el);
        });
        ajustarInverso();
    }
    function ajustarInverso() {
        if (panzoom) marcasAps.style.setProperty('--wf-inv', 1 / panzoom.getScale());
    }
    const pctDoPonteiro = (cx, cy) => {
        const r = img.getBoundingClientRect();
        return { x: (cx - r.left) / r.width * 100, y: (cy - r.top) / r.height * 100 };
    };

    // ===================== Salvar (AJAX) =====================
    async function salvarAp(ap, campos) {
        $('ed-salvo').textContent = 'salvando…';
        const r = await fetch(`${URL_AP}/${ap.id}/posicao`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(campos),
        });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) {
            const msg = j.errors ? Object.values(j.errors).flat().join(' ') : (j.message || 'Erro ao salvar o AP.');
            toast(msg, true);
            $('ed-salvo').textContent = '';
            return false;
        }
        Object.assign(ap, j.ap);
        $('ed-salvo').textContent = 'salvo';
        return true;
    }
    let tSalvar = null;
    function salvarDepois(ap, campos) {
        clearTimeout(tSalvar);
        salvarDepois.pendente = Object.assign(salvarDepois.pendente || {}, campos);
        $('ed-salvo').textContent = '…';
        tSalvar = setTimeout(() => { const c = salvarDepois.pendente; salvarDepois.pendente = null; salvarAp(ap, c); }, 500);
    }

    // ===================== Arrastar / girar AP =====================
    marcasAps.addEventListener('pointerdown', (e) => {
        if (PUBLICO) return;                  // visualização pública: nada se move
        const el = e.target.closest('.wf-ap');
        if (!el) return;
        e.stopPropagation();
        e.preventDefault();
        const ap = APS.find(a => a.id === Number(el.dataset.id));
        const girando = !!e.target.closest('.girar');
        const ini = { x: e.clientX, y: e.clientY };
        let moveu = false;
        panzoom.setOptions({ disablePan: true });
        const mover = (ev) => {
            if (!moveu && Math.hypot(ev.clientX - ini.x, ev.clientY - ini.y) < 4) return;
            moveu = true;
            if (!girando) el.classList.add('arrastando');
            if (girando) {
                const c = el.querySelector('.ponto').getBoundingClientRect();
                const ang = Math.atan2(ev.clientX - (c.left + c.width / 2), -(ev.clientY - (c.top + c.height / 2))) * 180 / Math.PI;
                ap.azimute = (Math.round(ang) + 360) % 360;
                el.style.setProperty('--az', ap.azimute + 'deg');
                if (selecionado === ap.id) { $('ed-azimute').value = ap.azimute; $('ed-azimute-valor').textContent = ap.azimute; window.atualizarSeletoresAzimute(); }
            } else {
                const p = pctDoPonteiro(ev.clientX, ev.clientY);
                ap.x = Math.max(0, Math.min(100, p.x)); ap.y = Math.max(0, Math.min(100, p.y));
                el.style.left = ap.x + '%'; el.style.top = ap.y + '%';
            }
            recalcular();
        };
        const soltar = () => {
            document.removeEventListener('pointermove', mover);
            document.removeEventListener('pointerup', soltar);
            el.classList.remove('arrastando');
            panzoom.setOptions({ disablePan: false });
            if (!moveu) { selecionar(ap.id); return; }
            salvarAp(ap, girando ? { azimute: ap.azimute } : { planta_id: PLANTA_ID, x: +ap.x.toFixed(4), y: +ap.y.toFixed(4) });
        };
        document.addEventListener('pointermove', mover);
        document.addEventListener('pointerup', soltar);
    });

    // Lista lateral: arrastar AP (não posicionado ou de outra planta) para esta planta
    function desenharLista() {
        const ul = $('wf-lista');
        ul.innerHTML = '';
        const lista = PUBLICO ? apsNaPlanta() : APS;
        $('wf-total').textContent = lista.length;
        $('wf-lista-vazia').style.display = lista.length ? 'none' : '';
        const ordem = a => a.planta === PLANTA_ID && a.x !== null ? 0 : (a.planta ? 2 : 1);
        [...lista].sort((a, b) => ordem(a) - ordem(b) || a.nome.localeCompare(b.nome)).forEach(ap => {
            const li = document.createElement('li');
            const aqui = ap.planta === PLANTA_ID && ap.x !== null;
            li.dataset.id = ap.id;
            li.draggable = !PUBLICO;
            if (selecionado === ap.id) li.className = 'sel';
            li.innerHTML = `<i class="fas fa-wifi" style="color:${aqui ? '#1d4ed8' : '#94a3b8'}"></i><span></span><small></small>`;
            li.querySelector('span').textContent = ap.nome + (textoCanal(ap) ? ` · ${textoCanal(ap)}` : '');
            li.querySelector('small').textContent = aqui ? 'nesta planta' : (ap.planta ? `em ${NOMES_PLANTAS[ap.planta] || 'outra planta'}` : 'sem posição');
            ul.appendChild(li);
        });
    }
    $('wf-lista').addEventListener('click', (e) => {
        const li = e.target.closest('li');
        if (!li) return;
        const ap = APS.find(a => a.id === Number(li.dataset.id));
        if (PUBLICO) { iluminarAp(ap.id); return; }
        if (ap.planta === PLANTA_ID && ap.x !== null) selecionar(ap.id);
        else toast('Arraste o AP para o lugar dele na planta.');
    });
    $('wf-lista').addEventListener('dragstart', (e) => {
        const li = e.target.closest('li');
        if (li) e.dataTransfer.setData('text/plain', li.dataset.id);
    });
    viewport.addEventListener('dragover', (e) => { e.preventDefault(); viewport.classList.add('is-drop'); });
    viewport.addEventListener('dragleave', (e) => { if (!viewport.contains(e.relatedTarget)) viewport.classList.remove('is-drop'); });
    viewport.addEventListener('drop', async (e) => {
        e.preventDefault();
        if (PUBLICO) return;
        viewport.classList.remove('is-drop');
        const ap = APS.find(a => a.id === Number(e.dataTransfer.getData('text/plain')));
        if (!ap) return;
        const p = pctDoPonteiro(e.clientX, e.clientY);
        if (p.x < 0 || p.x > 100 || p.y < 0 || p.y > 100) { toast('Solte o AP em cima da planta.', true); return; }
        const antes = { planta: ap.planta, x: ap.x, y: ap.y };
        Object.assign(ap, { planta: PLANTA_ID, x: p.x, y: p.y });
        if (!(await salvarAp(ap, { planta_id: PLANTA_ID, x: +p.x.toFixed(4), y: +p.y.toFixed(4) }))) Object.assign(ap, antes);
        selecionar(ap.id);
        tudo();
    });

    // ===================== Editor do AP selecionado =====================
    function selecionar(id) {
        selecionado = id;
        const ap = APS.find(a => a.id === id);
        $('wf-editor').style.display = ap ? '' : 'none';
        if (ap) {
            $('ed-titulo').textContent = ap.nome;
            $('ed-tipo').textContent = [TIPOS[ap.tipo] ? TIPOS[ap.tipo].nome : '', ap.ip ? 'IP ' + ap.ip : '', ap.patrimonio && ap.mac ? ap.mac : ''].filter(Boolean).join(' · ');
            $('ed-editar').href = `${URL_EDITAR}/${ap.id}/edit`;
            document.querySelectorAll('input[name=ed-montagem]').forEach(r => r.checked = r.value === ap.montagem);
            $('ed-azimute').value = ap.azimute || 0;
            $('ed-azimute-valor').textContent = ap.azimute || 0;
            window.atualizarSeletoresAzimute();
            $('ed-grupo-azimute').style.display = ap.montagem === 'parede' ? '' : 'none';
            $('ed-canal-5g').value = ap.canal_5g ?? '';
            $('ed-canal-2g').value = ap.canal_2g ?? '';
            $('ed-largura-5g').value = ap.largura_5g ?? '';
            $('ed-largura-2g').value = ap.largura_2g ?? '';
            $('ed-potencia').value = String(+ap.ajuste || 0);
            $('ed-altura').value = ap.altura;
            $('ed-salvo').textContent = '';
        }
        desenharAps();
        desenharLista();
    }
    const apSel = () => APS.find(a => a.id === selecionado);
    document.querySelectorAll('input[name=ed-montagem]').forEach(r => r.addEventListener('change', () => {
        const ap = apSel();
        ap.montagem = r.value;
        // altura típica de cada montagem
        if (ap.montagem === 'parede' && +ap.altura === 2.8) ap.altura = 2.2;
        if (ap.montagem === 'teto' && +ap.altura === 2.2) ap.altura = 2.8;
        $('ed-altura').value = ap.altura;
        $('ed-grupo-azimute').style.display = ap.montagem === 'parede' ? '' : 'none';
        desenharAps(); recalcular();
        salvarDepois(ap, { montagem: ap.montagem, altura: ap.altura });
    }));
    $('ed-azimute').addEventListener('input', function () {
        const ap = apSel();
        ap.azimute = +this.value;
        $('ed-azimute-valor').textContent = ap.azimute;
        const el = marcasAps.querySelector(`.wf-ap[data-id="${ap.id}"]`);
        if (el) el.style.setProperty('--az', ap.azimute + 'deg');
        recalcular();
        salvarDepois(ap, { azimute: ap.azimute });
    });
    [['ed-canal-5g', 'canal_5g'], ['ed-canal-2g', 'canal_2g'], ['ed-largura-5g', 'largura_5g'], ['ed-largura-2g', 'largura_2g']].forEach(([id, campo]) => $(id).addEventListener('change', function () {
        const ap = apSel();
        ap[campo] = this.value !== '' ? +this.value : null;
        tudo();
        salvarDepois(ap, { [campo]: ap[campo] });
    }));
    $('ed-potencia').addEventListener('change', function () {
        const ap = apSel();
        ap.ajuste = +this.value;
        recalcular();
        salvarDepois(ap, { ajuste_potencia: ap.ajuste });
    });
    $('ed-altura').addEventListener('change', function () {
        const ap = apSel();
        ap.altura = Math.max(0.3, Math.min(20, +this.value || 2.8));
        recalcular();
        salvarDepois(ap, { altura: ap.altura });
    });
    $('ed-remover').addEventListener('click', async () => {
        const ap = apSel();
        if (!confirm(`Tirar o ${ap.nome} desta planta? (o cadastro do AP continua)`)) return;
        if (await salvarAp(ap, { planta_id: null })) {
            selecionado = null;
            $('wf-editor').style.display = 'none';
            tudo();
        }
    });
    $('ed-fechar').addEventListener('click', () => { selecionado = null; $('wf-editor').style.display = 'none'; desenharAps(); desenharLista(); });

    // ===================== Leitura do sinal no ponteiro =====================
    const tip = $('wf-tip');
    viewport.addEventListener('pointermove', (e) => {
        if (!temEscala || !mascara || e.buttons) { tip.style.opacity = 0; return; }
        const p = pctDoPonteiro(e.clientX, e.clientY);
        if (p.x < REG_PCT.x || p.x > REG_PCT.x + REG_PCT.w || p.y < REG_PCT.y || p.y > REG_PCT.y + REG_PCT.h) { tip.style.opacity = 0; return; }
        const xm = p.x / 100 * WM, ym = p.y / 100 * HM;
        let melhor = null;
        apsNaPlanta().forEach(ap => {
            const f = apFisico(ap);
            if (!f) return;
            const s = sinal(f, xm, ym, mascara, parametros());
            if (!melhor || s.rssi > melhor.s.rssi) melhor = { ap, s };
        });
        if (!melhor || melhor.s.rssi < -110) { tip.style.opacity = 0; return; }
        tip.textContent = `${Math.round(melhor.s.rssi)} dBm · ${melhor.ap.nome}${textoCanal(melhor.ap) ? ' (' + textoCanal(melhor.ap) + ')' : ''} · ${melhor.s.paredes} parede(s) · ${melhor.s.dist.toFixed(1).replace('.', ',')} m`;
        tip.style.left = (e.clientX + 14) + 'px';
        tip.style.top = (e.clientY + 14) + 'px';
        tip.style.opacity = 1;
    });
    viewport.addEventListener('pointerleave', () => tip.style.opacity = 0);

    // ===================== Banda, legenda, ajustes =====================
    function aplicarBanda() {
        document.querySelectorAll('.wf-banda .btn').forEach(b => b.classList.toggle('ativo', b.dataset.banda === banda));
        document.querySelectorAll('.banda-nome').forEach(s => s.textContent = banda === '2g' ? '2,4 GHz' : '5 GHz');
        try { localStorage.setItem('wf-banda', banda); } catch (e) {}
    }
    document.querySelectorAll('.wf-banda .btn').forEach(b => b.addEventListener('click', () => { banda = b.dataset.banda; aplicarBanda(); tudo(); }));
    function desenharLegenda() {
        const topo = CORES[0].dbm, base = CORES[CORES.length - 1].dbm;
        const pos = dbm => ((topo - dbm) / (topo - base) * 100).toFixed(1) + '%';
        const grad = CORES.map(c => `rgb(${c.cor.join(',')}) ${pos(c.dbm)}`).join(', ');
        let marcas = '';
        for (let d = topo; d >= base; d -= 10) marcas += `<span class="marca" style="top:${pos(d)}">${d} dBm</span>`;
        let faixas = '';
        FAIXAS.forEach(([d, t]) => { faixas += `<span class="faixa" style="top:${pos(d)}">${t}</span>`; });
        $('wf-legenda').innerHTML = `<div class="wf-escala"><div class="barra" style="background: linear-gradient(180deg, ${grad});"></div>
            <div class="marcas">${marcas}</div><div class="faixas">${faixas}</div></div>
            <div class="text-muted mt-2"><span style="display:inline-block;width:18px;height:0;border-top:3px solid rgb(120,53,15);vertical-align:middle;margin-right:4px;"></span>Contorno: limite escolhido na barra ("Contorno em"); fora dele, branco. Valores aproximados, do AP até um cliente a 1 m do piso.</div>`;
    }
    $('wf-opacidade').addEventListener('input', function () { canvasCalor.style.opacity = this.value; });
    $('wf-ver-salas').addEventListener('change', function () { $('wf-salas').classList.toggle('oculto', !this.checked); });
    $('wf-limite').value = String(limite);
    if (!$('wf-limite').value) { limite = -67; $('wf-limite').value = '-67'; }
    $('wf-limite').addEventListener('change', function () {
        limite = Number(this.value);
        try { localStorage.setItem('wf-contorno', limite); } catch (e) {}
        pintar();
    });
    $('wf-ver-paredes').addEventListener('change', desenharParedes);

    function mostrarCfg() {
        $('cf-parede-2g').value = CFG.parede_2g;
        $('cf-parede-5g').value = CFG.parede_5g;
        $('cf-limiar').value = CFG.limiar; $('cf-limiar-valor').textContent = CFG.limiar;
        $('cf-cliente').value = CFG.perda_cliente; $('cf-cliente-valor').textContent = CFG.perda_cliente;
        $('cf-dentro').checked = !!CFG.so_dentro;
        $('cf-minimo').value = CFG.tamanho_minimo; $('cf-minimo-valor').textContent = (+CFG.tamanho_minimo).toFixed(1).replace('.', ',');
        $('cf-expoente').value = CFG.expoente; $('cf-expoente-valor').textContent = (+CFG.expoente).toFixed(1).replace('.', ',');
    }
    $('cf-parede-2g').addEventListener('change', function () { CFG.parede_2g = +this.value; recalcular(); });
    $('cf-parede-5g').addEventListener('change', function () { CFG.parede_5g = +this.value; recalcular(); });
    let tMasc = null;
    $('cf-limiar').addEventListener('input', function () {
        CFG.limiar = +this.value;
        $('cf-limiar-valor').textContent = CFG.limiar;
        clearTimeout(tMasc);
        tMasc = setTimeout(() => { if (imagemPlanta && temEscala) { construirMascara(); recalcular(); } }, 250);
    });
    $('cf-cliente').addEventListener('input', function () {
        CFG.perda_cliente = +this.value;
        $('cf-cliente-valor').textContent = CFG.perda_cliente;
        recalcular();
    });
    $('cf-dentro').addEventListener('change', function () { CFG.so_dentro = this.checked; pintar(); });
    $('cf-minimo').addEventListener('input', function () {
        CFG.tamanho_minimo = +this.value;
        $('cf-minimo-valor').textContent = CFG.tamanho_minimo.toFixed(1).replace('.', ',');
        clearTimeout(tMasc);
        tMasc = setTimeout(() => { if (imagemPlanta && temEscala) { construirMascara(); recalcular(); } }, 300);
    });
    $('cf-expoente').addEventListener('input', function () {
        CFG.expoente = +this.value;
        $('cf-expoente-valor').textContent = (+CFG.expoente).toFixed(1).replace('.', ',');
        recalcular();
    });
    $('cf-salvar').addEventListener('click', async () => {
        const r = await fetch(URL_CONFIG, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(CFG),
        });
        toast(r.ok ? 'Ajustes da planta salvos.' : 'Erro ao salvar os ajustes.', !r.ok);
    });

    // ===================== Lista lateral ilumina o AP na planta (sem zoom) =====================
    const marcadorDe = id => marcasAps.querySelector(`.wf-ap[data-id="${id}"]`);
    $('wf-lista').addEventListener('mouseover', e => {
        const li = e.target.closest('li');
        marcasAps.querySelectorAll('.wf-ap.realce').forEach(m => m.classList.remove('realce'));
        if (li) marcadorDe(li.dataset.id)?.classList.add('realce');
    });
    $('wf-lista').addEventListener('mouseleave', () => marcasAps.querySelectorAll('.wf-ap.realce').forEach(m => m.classList.remove('realce')));
    function iluminarAp(id) {
        const el = marcadorDe(id);
        if (!el) return;
        marcasAps.querySelectorAll('.wf-ap.foco').forEach(m => m.classList.remove('foco'));
        void el.offsetWidth;                    // reinicia a animação se clicar de novo
        el.classList.add('foco');
        clearTimeout(iluminarAp._t);
        iluminarAp._t = setTimeout(() => el.classList.remove('foco'), 3500);
    }

    function tudo() { desenharAps(); desenharLista(); recalcular(); atualizarConflitos(); }

    // ===================== Início =====================
    async function iniciar() {
        // O quadro ganha a altura da planta (até 78% da tela), e a primeira visão mostra a planta inteira
        const ajustarQuadro = () => {
            if (!viewport.closest('.modo-foco')) {
                // embutida: o limite é a tela da página do prédio (a janela do iframe acompanha o conteúdo)
                const tela = EMBED ? (window.parent.innerHeight || 800) : window.innerHeight;
                viewport.style.height = Math.min(tela * 0.78, alvo.offsetHeight + 2) + 'px';
            }
        };
        ajustarQuadro();
        panzoom = Panzoom(alvo, { maxScale: 15, minScale: 0.2, startScale: 1, origin: '0 0' });
        // escala que faz a planta inteira caber no quadro, centralizada
        const enquadrar = () => {
            const s = Math.min(1, viewport.clientWidth / alvo.offsetWidth, viewport.clientHeight / alvo.offsetHeight);
            panzoom.zoom(s, { animate: false });
            setTimeout(() => panzoom.pan(
                (viewport.clientWidth / s - alvo.offsetWidth) / 2,
                (viewport.clientHeight / s - alvo.offsetHeight) / 2,
                { animate: false }), 0);
            setTimeout(ajustarInverso, 20);
        };
        setTimeout(enquadrar, 50);
        window.addEventListener('resize', () => { ajustarQuadro(); enquadrar(); });
        // embutida, a roda rola a página do prédio; zoom só com Ctrl (ou ⌘)
        viewport.addEventListener('wheel', e => { if (!EMBED || e.ctrlKey || e.metaKey) panzoom.zoomWithWheel(e); });
        alvo.addEventListener('panzoomchange', ajustarInverso);
        $('btnZoomIn').addEventListener('click', panzoom.zoomIn);
        $('btnZoomOut').addEventListener('click', panzoom.zoomOut);
        $('btnZoomReset').addEventListener('click', enquadrar);
        canvasCalor.style.opacity = $('wf-opacidade').value;
        aplicarBanda(); desenharLegenda(); mostrarCfg(); desenharAps(); desenharLista(); atualizarConflitos();
        if (!temEscala) { $('wf-status').textContent = 'Defina a escala da planta para calcular a cobertura.'; return; }
        $('wf-status').textContent = 'Detectando paredes…';
        try {
            imagemPlanta = await carregarImagem();
            construirMascara();
            prepararGrade();
            recalcular();
        } catch (e) {
            $('wf-status').textContent = 'Não foi possível ler a planta para detectar as paredes.';
        }
    }
    if (img.complete) iniciar(); else img.addEventListener('load', iniciar);
})();
</script>
@endsection
