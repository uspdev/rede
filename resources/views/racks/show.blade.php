@extends('main')

@section('content')

<br>

<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center">
            <span class="h4 mb-0 text-dark">
                <i class="fas fa-server"></i> Rack: {{ $rack->nome }}
                <small class="text-muted">
                    @if($rack->telecomRoom){{ $rack->telecomRoom->nome }} · @endif{{ $rack->predio->nome }}
                </small>
            </span>
            <div class="d-flex gap-2 flex-wrap justify-content-end">
            <a href="{{ route('racks.edit', ['rack' => $rack]) }}" class="btn btn-outline-secondary" title="Renomear ou mudar de Telecommunications Room">
                <i class="fas fa-pen"></i> Editar
            </a>
            <form action="{{ route('racks.destroy', ['rack' => $rack]) }}" method="POST" class="d-inline">
                @csrf
                @method('DELETE')
                @php $temItens = $rack->patchPanels->isNotEmpty() || $rack->networkSwitches->isNotEmpty(); @endphp
                <button type="submit" class="btn btn-outline-danger"
                        @if($temItens) title="Para excluir, primeiro remova os patch panels e switches deste rack"
                        onclick="alert('O rack {{ $rack->nome }} ainda tem patch panels ou switches. Exclua ou mova-os antes de excluir o rack.'); return false;"
                        @else onclick="return confirm('Excluir o rack {{ $rack->nome }}?')" @endif>
                    <i class="fas fa-trash"></i> Excluir
                </button>
            </form>
            <div class="dropdown d-inline-block">
                <button type="button" class="btn btn-light border  dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><i class="fas fa-print"></i> Imprimir / PDF</button>
                <div class="dropdown-menu dropdown-menu-right">
                    <a class="dropdown-item" target="_blank" href="{{ route('racks.imprimir', ['rack' => $rack]) }}"><i class="fas fa-server fa-fw text-muted"></i> Patch cords <small class="text-muted d-block ml-4">ligar patch panels nos switches (sem salas)</small></a>
                    <a class="dropdown-item" target="_blank" href="{{ route('racks.imprimir-pontos', ['rack' => $rack]) }}"><i class="fas fa-door-open fa-fw text-muted"></i> Pontos nas salas <small class="text-muted d-block ml-4">achar os pontos, sala a sala</small></a>
                    <a class="dropdown-item" target="_blank" href="{{ route('racks.imprimir-equipamentos', ['rack' => $rack]) }}"><i class="fas fa-desktop fa-fw text-muted"></i> Equipamentos nas salas <small class="text-muted d-block ml-4">o que está ligado em cada ponto</small></a>
                </div>
            </div>
            <a href="{{ $rack->telecomRoom ? route('telecom-rooms.show', ['telecomRoom' => $rack->telecomRoom]) : route('predios.trs', ['predio' => $rack->predio]) }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
            </div>
        </div>
    </div>

    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h2 class="h5 mb-0">Patch Panels</h2>
                        @can('user')
                        <a href="{{ route('patch-panels.create', ['rack_id' => $rack->id]) }}" class="btn btn-success btn-sm">
                            <i class="fas fa-plus"></i> Novo
                        </a>
                        @endcan
                    </div>
                    <div class="card-body">
                        @if($rack->patchPanels->isEmpty())
                        <div class="alert alert-info">Nenhum patch panel cadastrado neste rack.</div>
                        @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th style="width: 30px;"></th>
                                        <th>Identificação / Portas</th>
                                        <th width="180px">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-patchpanels" data-rack-id="{{ $rack->id }}">
                                    @foreach($rack->patchPanels as $patchPanel)
                                    <tr data-id="{{ $patchPanel->id }}">
                                        <td class="align-middle" style="cursor: grab;">
                                            <i class="fas fa-grip-vertical text-muted"></i>
                                        </td>
                                        <td>
                                            <strong>{{ $patchPanel->nome }}</strong><br>
                                            <small class="text-muted">{{ $patchPanel->qtde_portas }} portas · {{ $patchPanel->rotuloIntervalo() }}</small>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="{{ route('patch-panels.show', ['patchPanel' => $patchPanel]) }}" class="btn btn-info btn-sm">
                                                    Ver
                                                </a>
                                                <a href="{{ route('patch-panels.edit', ['patchPanel' => $patchPanel]) }}" class="btn btn-warning btn-sm">
                                                    Editar
                                                </a>
                                                <a href="{{ route('patch-panels.excluir', ['patchPanel' => $patchPanel]) }}" class="btn btn-danger btn-sm">
                                                    Excluir
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h2 class="h5 mb-0">Switches</h2>
                        @can('user')
                        <a href="{{ route('switches.create', ['rack_id' => $rack->id]) }}" class="btn btn-success btn-sm">
                            <i class="fas fa-plus"></i> Novo
                        </a>
                        @endcan
                    </div>
                    <div class="card-body">
                        @if($rack->networkSwitches->isEmpty())
                        <div class="alert alert-info">Nenhum switch cadastrado neste rack.</div>
                        @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th style="width: 30px;"></th>
                                        <th>Hostname / Modelo</th>
                                        <th width="180px">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-switches" data-rack-id="{{ $rack->id }}">
                                    @foreach($rack->networkSwitches as $switch)
                                    <tr data-id="{{ $switch->id }}">
                                        <td class="align-middle" style="cursor: grab;">
                                            <i class="fas fa-grip-vertical text-muted"></i>
                                        </td>
                                        <td>
                                            <strong>{{ $switch->hostname }}</strong><br>
                                            <small class="text-muted">{{ $switch->modeloSwitch?->nome ?? 'Sem modelo' }}</small><br>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                @can('admin')
                                                <a href="{{ route('switches.show', ['switch' => $switch]) }}" class="btn btn-info btn-sm">
                                                    Ver
                                                </a>
                                                @endcan
                                                <a href="{{ route('switches.edit', ['switch' => $switch]) }}" class="btn btn-warning btn-sm">
                                                    Editar
                                                </a>
                                                <a href="{{ route('switches.excluir', ['switch' => $switch]) }}" class="btn btn-danger btn-sm">
                                                    Excluir
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Seção dos desenhos -->
        <div class="net-toolbar mt-4" id="net-toolbar">
            <button type="button" class="btn btn-sm btn-outline-primary" id="net-toggle">
                <i class="fas fa-link"></i> Conectar portas
            </button>
            <span class="net-hint" id="net-hint"></span>
            <span class="net-sel-chip" id="net-sel-chip"></span>
        </div>
        <style>
            /*
             * Desenho do rack: [canal][trilho][equipamento][trilho][canal]
             * Os equipamentos têm a mesma largura (19") e as orelhas ficam sobre os trilhos.
             * Os canais laterais são os organizadores verticais por onde descem os patch cords.
             */
            .rk-wrap { overflow-x: auto; padding: 4px 0 8px; }
            .rk-gabinete {
                --rk-eq: 1080px; --rk-trilho: 20px; --rk-canal: 46px;
                --rk-inicio: 36px; /* onde começa a primeira porta, medido da borda esquerda do equipamento */
                zoom: var(--rk-zoom, 1.4); /* tamanho do desenho (controle "Tamanho") */
                position: relative;
                width: calc(var(--rk-eq) + 2 * (var(--rk-trilho) + var(--rk-canal)));
                padding: 18px 0;
                background: #d9dde1;
                border: 2px solid #30353a; border-radius: 6px;
                box-shadow: inset 0 0 0 4px #9aa1a8;
            }
            .rk-canal, .rk-trilho { position: absolute; top: 6px; bottom: 6px; }
            .rk-canal { width: var(--rk-canal); background:
                repeating-linear-gradient(180deg, transparent 0 14px, rgba(0,0,0,.10) 14px 16px), #c3c8cd; }
            .rk-canal.esq { left: 4px; border-right: 1px solid #a3a9af; }
            .rk-canal.dir { right: 4px; border-left: 1px solid #a3a9af; }
            .rk-trilho { width: var(--rk-trilho); background:
                repeating-linear-gradient(180deg, transparent 0 5px, #2b2f33 5px 10px, transparent 10px 15px) center / 6px 100% no-repeat,
                linear-gradient(90deg, #8e959c, #b9bfc5 50%, #8e959c); }
            .rk-trilho.esq { left: calc(4px + var(--rk-canal)); }
            .rk-trilho.dir { right: calc(4px + var(--rk-canal)); }

            /* de trilho a trilho: as orelhas (18px) ficam sobre os trilhos */
            .rk-u { position: relative; z-index: 1; width: calc(var(--rk-eq) + 2 * var(--rk-trilho) - 12px); margin: 0 auto; }
            .rk-u + .rk-u { margin-top: 56px; } /* vão por onde passam os cabos */
            .rk-u > .pp-panel, .rk-u > .sw-chassis { width: 100%; }
            /* entre o último patch panel e o primeiro switch: vão um pouco maior */
            .rk-separador { height: 56px; }
            /* faixa clara (como uma tampa com etiqueta) com a legenda dos switches */
            .rk-legenda {
                margin-bottom: 56px; padding: 7px 16px;
                background: linear-gradient(180deg, #fbfcfd, #eef1f4); border: 1px solid #aab1b8; border-radius: 3px;
                box-shadow: 0 1px 2px rgba(0,0,0,.2);
            }
            .rk-legenda .net-legend { margin: 0; }

            /* informações dentro do equipamento (espaço livre do painel / bloco de marca do switch) */
            .rk-info-in { align-self: center; display: flex; flex-direction: column; align-items: flex-end; gap: 4px;
                          font: 500 11px/1.2 system-ui, sans-serif; color: #c3c9cf; white-space: nowrap; }
            .rk-btn-cabos { font-size: 11px; line-height: 1.2; padding: 2px 7px; color: #dbe7ff; border: 1px solid #5c86d6; background: rgba(13,110,253,.15); }
            .rk-btn-cabos:hover { color: #fff; background: rgba(13,110,253,.45); }
            .rk-u.is-cabos .rk-btn-cabos { color: #fff; background: #0d6efd; border-color: #0d6efd; }

            /* Etiqueta branca de identificação colada na frente do equipamento */
            .rk-etiqueta {
                padding: 3px 9px; z-index: 1;
                background: linear-gradient(180deg, #ffffff, #eef0f2); color: #111;
                font: 700 12px/1.15 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: .02em;
                border-radius: 2px; white-space: nowrap; text-decoration: none;
                box-shadow: inset 0 0 0 1px #c9ced3, 0 1px 2px rgba(0,0,0,.5);
            }
            a.rk-etiqueta:hover { color: #0d6efd; text-decoration: none; box-shadow: inset 0 0 0 1px #0d6efd, 0 1px 2px rgba(0,0,0,.5); }
        </style>
        <div class="card" id="net-card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h3 class="h6 mb-0">Desenho do rack</h3>
                <label class="small mb-0 d-flex align-items-center gap-2" title="Tamanho do desenho do rack">
                    Tamanho
                    <input type="range" id="rk-zoom" min="0.8" max="2.2" step="0.1" value="1.4" style="width: 140px;" autocomplete="off">
                    <span id="rk-zoom-valor" style="min-width: 36px;">140%</span>
                </label>
            </div>
            <div class="card-body">
                {{-- legenda dos patch panels em cima do rack (perto deles) --}}
                @include('partials.termos-portas', ['classe' => 'mb-2'])
                <div class="mb-2">
                    @include('racks.partials.patch_panel', ['parte' => 'legenda'])
                </div>
                <div class="rk-wrap" id="net-diagramas">
                    <div class="rk-gabinete">
                        <div class="rk-canal esq"></div><div class="rk-trilho esq"></div>
                        <div class="rk-trilho dir"></div><div class="rk-canal dir"></div>
                        @include('racks.partials.patch_panel', ['parte' => 'unidades'])
                        @if($rack->patchPanels->isNotEmpty() && $rack->networkSwitches->isNotEmpty())
                            <div class="rk-separador"></div>
                        @endif
                        @if($rack->networkSwitches->isNotEmpty())
                            {{-- legenda dos switches, numa faixa logo antes do primeiro switch --}}
                            <div class="rk-u rk-legenda">
                                @include('racks.partials.equipment', ['parte' => 'legenda'])
                            </div>
                        @endif
                        @include('racks.partials.equipment', ['parte' => 'unidades'])
                        @if($rack->patchPanels->isEmpty() && $rack->networkSwitches->isEmpty())
                            <div class="text-muted small text-center position-relative" style="z-index: 1;">Rack vazio.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @include('racks.partials.conexoes')
        <script>
        (function () {
            const gab = document.querySelector('.rk-gabinete');
            const faixa = document.getElementById('rk-zoom');
            const valor = document.getElementById('rk-zoom-valor');
            if (!gab || !faixa) return;
            function aplicar(z, salvar) {
                gab.style.setProperty('--rk-zoom', z);
                faixa.value = z;
                valor.textContent = Math.round(z * 100) + '%';
                if (salvar) { try { localStorage.setItem('rack-zoom', z); } catch (e) {} }
                // cabos e caixas recalculam com o novo tamanho
                window.dispatchEvent(new Event('resize'));
            }
            let inicial = 1.4;
            try { inicial = parseFloat(localStorage.getItem('rack-zoom')) || 1.4; } catch (e) {}
            aplicar(inicial, false);
            faixa.addEventListener('input', () => aplicar(parseFloat(faixa.value), true));
        })();
        </script>
    </div>
</div>


@include('partials.auditoria', ['model' => $rack, 'filhos' => [[\App\Models\NetworkSwitch::class, 'rack_id'], [\App\Models\PatchPanel::class, 'rack_id']]])
@endsection

@section('javascripts_bottom')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
<script>
function initTableSortable(tbodyId, tipo) {
    const tbody = document.getElementById(tbodyId);
    if (!tbody || tbody.children.length === 0) return;

    const rackId = tbody.getAttribute('data-rack-id');

    new Sortable(tbody, {
        handle: 'td:first-child',
        animation: 150,
        ghostClass: 'table-active',
        onEnd: function() {
            const itens = [];
            tbody.querySelectorAll('tr[data-id]').forEach((row, index) => {
                itens.push({
                    tipo: tipo,
                    id: row.getAttribute('data-id'),
                    ordem: index + 1
                });
            });

            fetch('/racks/' + rackId + '/reordenar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ itens: itens })
            })
            .then(r => {
                if (!r.ok) throw new Error('Erro ao salvar');
                return r.json();
            })
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            })
            .catch(err => {
                alert('Erro ao reordenar: ' + err.message);
                window.location.reload();
            });
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    initTableSortable('tbody-switches', 'switch');
    initTableSortable('tbody-patchpanels', 'patchpanel');
});
</script>
@endsection
