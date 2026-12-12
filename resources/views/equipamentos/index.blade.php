@extends('main')

@section('content')
<style>
    /* interfaces adicionais (ex.: Wi-Fi) nas colunas MAC, IP e Rede */
    .eq-if { font-size: .8rem; color: #6c757d; margin-top: .2rem; padding-top: .2rem; border-top: 1px dashed #dee2e6; }
    .eq-if code { font-size: .8rem; }
</style>
<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-desktop"></i> Equipamentos {{ request()->boolean('desativados') ? 'desativados' : 'ativos' }}</h1>
            <div class="d-flex gap-2">
                <a href="{{ route('equipamentos.exportar', request()->query()) }}" class="btn btn-outline-dark"><i class="fas fa-file-csv"></i> Exportar (CSV)</a>
                <a href="{{ route('equipamentos.create') }}" class="btn btn-success"><i class="fas fa-plus"></i> Novo equipamento</a>
            </div>
        </div>
    </div>
    <div class="card-body">
        @php($fmt = fn ($n) => number_format($n, 0, ',', '.'))
        <div class="d-flex flex-wrap mb-3" style="gap: .75rem;">
            <a href="{{ route('equipamentos.index') }}" class="border rounded px-3 py-2 text-reset text-decoration-none bg-light">
                <div class="small text-muted"><i class="fas fa-network-wired text-success"></i> Ativos com IP{{ Gate::allows('admin') ? '' : ' nas suas redes' }}</div>
                <div class="h4 mb-0">{{ $fmt($totais['ativos']) }}</div>
            </a>
            @if($totais['rede'])
                <div class="border rounded px-3 py-2 bg-light">
                    <div class="small text-muted"><i class="fas fa-sitemap text-primary"></i> Ativos em {{ $totais['rede']->nome }}</div>
                    <div class="h4 mb-0">{{ $fmt($totais['naRede']) }} <small class="text-muted" style="font-size: .8rem;">· {{ $fmt($totais['livres']) }} IPs livres</small></div>
                </div>
            @endif
            @if(!is_null($totais['desativados']))
                <a href="{{ route('equipamentos.index', ['desativados' => 1]) }}" class="border rounded px-3 py-2 text-reset text-decoration-none bg-light">
                    <div class="small text-muted"><i class="fas fa-power-off text-secondary"></i> Desativados</div>
                    <div class="h4 mb-0 text-muted">{{ $fmt($totais['desativados']) }}</div>
                </a>
            @endif
        </div>

        <form method="GET" action="{{ route('equipamentos.index') }}" class="mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="MAC, patrimônio, IP, local ou descrição">
                </div>
                <div class="col-md-2">
                    <select name="tipo_equipamento_id" class="form-select">
                        <option value="">Todos os tipos</option>
                        @foreach($tiposEquipamento as $tipo)
                            <option value="{{ $tipo->id }}" @selected(request('tipo_equipamento_id') == $tipo->id)>{{ $tipo->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="rede_id" class="form-select">
                        <option value="">Todas as redes</option>
                        @foreach($redes as $rede)
                            <option value="{{ $rede->id }}" @selected(request('rede_id') == $rede->id)>{{ $rede->rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    @can('admin')
                        <label class="mb-0"><input type="checkbox" class="form-check-input solto" name="desativados" value="1" @checked(request()->boolean('desativados'))> Desativados</label>
                    @endcan
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                    @if(request()->hasAny(['search', 'rede_id', 'tipo_equipamento_id', 'desativados']))
                        <a href="{{ route('equipamentos.index') }}" class="btn btn-link">limpar</a>
                    @endif
                </div>
            </div>
        </form>

        <p class="small text-muted mb-2">{{ $fmt($equipamentos->total()) }} equipamento(s) nesta busca.</p>

        @if($equipamentos->isEmpty())
            <div class="alert alert-info">Nenhum equipamento encontrado.</div>
        @else
            {{-- Tipos em lote: marque os equipamentos (ou "todos da busca") e escolha os tipos --}}
            <form id="lote" method="POST" action="{{ route('equipamentos.tipos-em-lote') }}" class="border rounded p-2 mb-2 bg-light" style="font-size: 14px;">
                @csrf
                @foreach(request()->only(['search', 'rede_id', 'tipo_equipamento_id', 'desativados']) as $k => $v)
                    <input type="hidden" name="filtro[{{ $k }}]" value="{{ $v }}">
                @endforeach
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <strong><i class="fas fa-tags"></i> Tipo em lote:</strong>
                    <span>definir o tipo</span>
                    <select name="tipo" id="lote-tipo" class="form-control form-control-sm" style="width: auto; min-width: 220px;">
                        <option value="">— sem tipo (tirar o tipo) —</option>
                        @foreach($tiposEquipamento as $t)
                            <option value="{{ $t->id }}">{{ $t->nome }}</option>
                        @endforeach
                    </select>
                    <span>em</span>
                    <label class="mb-0 d-inline-flex align-items-center gap-1"><input type="radio" name="todos" value="0" checked> <span id="lote-n">0</span> marcado(s)</label>
                    <label class="mb-0 d-inline-flex align-items-center gap-1"><input type="radio" name="todos" value="1"> todos os {{ $fmt($equipamentos->total()) }} da busca</label>
                    <button type="submit" class="btn btn-primary btn-sm" id="lote-ok">Aplicar</button>
                </div>
                <small class="text-muted">Cada equipamento tem um só tipo: o escolhido substitui o atual. A porta do patch panel de cada um recebe o tipo de porta mapeado no tipo (Tipos de equipamento).</small>
            </form>

            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 28px;"><input type="checkbox" id="lote-todos" title="Marcar todos desta página"></th>
                            <th>MAC address</th>
                            <th>Patrimônio</th>
                            <th>Tipo</th>
                            <th>IP</th>
                            <th>Rede</th>
                            <th>Prédio</th>
                            <th class="text-nowrap">Patch panel · porta</th>
                            <th class="text-nowrap">Switch · porta</th>
                            <th>Local / descrição</th>
                            <th style="width: 110px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($equipamentos as $equipamento)
                            <tr>
                                <td><input type="checkbox" class="lote-ck" name="ids[]" value="{{ $equipamento->id }}" form="lote"></td>
                                <td>
                                    <a href="{{ route('equipamentos.show', $equipamento) }}"><code>{{ $equipamento->macaddress }}</code></a>
                                    {{-- interfaces adicionais (ex.: Wi-Fi) --}}
                                    @foreach($equipamento->interfaces as $interface)
                                        <div class="eq-if text-nowrap" title="Interface adicional"><i class="fas fa-network-wired"></i> {{ $interface->rotulo }}: <code>{{ $interface->macaddress }}</code></div>
                                    @endforeach
                                </td>
                                <td>{{ $equipamento->patrimonio }}</td>
                                <td>
                                    @foreach($equipamento->tipos as $tipo)
                                        @include('tipos-equipamento.badge', ['tipo' => $tipo])
                                    @endforeach
                                </td>
                                <td class="text-nowrap">
                                    {!! $equipamento->ip ? e($equipamento->ip) : '<span class="badge bg-secondary">desativado</span>' !!}
                                    @foreach($equipamento->interfaces as $interface)
                                        <div class="eq-if" title="IP da interface {{ $interface->rotulo }}"><i class="fas fa-network-wired"></i> {{ $interface->rotulo }}: {{ $interface->ip ?: 'sem IP' }}</div>
                                    @endforeach
                                </td>
                                <td>
                                    @if($equipamento->rede)
                                        @can('admin')
                                            <a href="{{ route('redes.show', $equipamento->rede) }}">{{ $equipamento->rede->nome }}</a>
                                        @else
                                            {{ $equipamento->rede->nome }}
                                        @endcan
                                        <br><small class="text-muted">{{ $equipamento->rede->iprede }}/{{ $equipamento->rede->cidr }}</small>
                                    @endif
                                    {{-- redes das interfaces adicionais (ex.: Wi-Fi) --}}
                                    @foreach($equipamento->interfaces as $interface)
                                        <div class="eq-if text-nowrap" title="Rede da interface {{ $interface->rotulo }}">
                                            <i class="fas fa-network-wired"></i> {{ $interface->rotulo }}:
                                            @if($interface->rede)
                                                @can('admin')
                                                    <a href="{{ route('redes.show', $interface->rede) }}">{{ $interface->rede->nome }}</a>
                                                @else
                                                    {{ $interface->rede->nome }}
                                                @endcan
                                                <span class="text-muted">{{ $interface->rede->iprede }}/{{ $interface->rede->cidr }}</span>
                                            @else
                                                sem rede
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                @php($sw = $equipamento->portaSwitch())
                                <td>{{ $equipamento->predioOndeFica()?->nome ?? '—' }}</td>
                                <td class="text-nowrap">
                                    @if($equipamento->patchPanel)
                                        @can('admin')
                                            <a href="{{ route('patch-panels.show', ['patchPanel' => $equipamento->patchPanel]) }}"><strong>{{ $equipamento->patchPanel->rotuloPorta($equipamento->porta_patch_panel) }}</strong></a>
                                        @else
                                            <strong>{{ $equipamento->patchPanel->rotuloPorta($equipamento->porta_patch_panel) }}</strong>
                                        @endcan
                                        <br><small class="text-muted">rack {{ $equipamento->patchPanel->rack?->nome }}</small>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @if($sw['switch'])
                                        @can('admin')
                                            <a href="{{ route('switches.show', ['switch' => $sw['switch']]) }}">{{ $sw['switch']->hostname }}</a>
                                        @else
                                            {{ $sw['switch']->hostname }}
                                        @endcan
                                        · <strong>{{ $sw['porta'] }}</strong>
                                        @if($sw['via'] === 'direto')<br><small class="text-muted">direto no switch</small>@endif
                                    @elseif($equipamento->patchPanel)
                                        <small class="text-muted">porta sem patch cord</small>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @if($equipamento->local){{ $equipamento->local }}<br>@endif
                                    {{ \Illuminate\Support\Str::limit($equipamento->descricao, 120) }}
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('equipamentos.edit', $equipamento) }}" class="btn btn-warning btn-sm" title="Editar"><i class="fas fa-pen"></i></a>
                                        <form action="{{ route('equipamentos.destroy', $equipamento) }}" method="POST">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm" title="Excluir" data-confirm="Excluir o equipamento {{ $equipamento->macaddress }}?" onclick="return confirm(this.dataset.confirm)"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $equipamentos->links() }}
            <script>
                (function () {
                    const cks = [...document.querySelectorAll('.lote-ck')];
                    const contar = () => {
                        const n = cks.filter(c => c.checked).length;
                        document.getElementById('lote-n').textContent = n;
                        if (n) document.querySelector('#lote input[name=todos][value="0"]').checked = true;
                    };
                    cks.forEach(c => c.addEventListener('change', contar));
                    document.getElementById('lote-todos').addEventListener('change', function () { cks.forEach(c => c.checked = this.checked); contar(); });
                    document.getElementById('lote').addEventListener('submit', function (e) {
                        const todos = this.querySelector('input[name=todos]:checked').value === '1';
                        const n = todos ? {{ $equipamentos->total() }} : cks.filter(c => c.checked).length;
                        if (!n) { e.preventDefault(); alert('Marque pelo menos um equipamento (ou escolha "todos da busca").'); return; }
                        const sel = document.getElementById('lote-tipo');
                        const texto = sel.value ? `Definir o tipo "${sel.options[sel.selectedIndex].text}"` : 'Tirar o tipo';
                        if (!confirm(`${texto} em ${n} equipamento(s)?`)) e.preventDefault();
                    });
                })();
            </script>
        @endif
    </div>
</div>
@endsection
