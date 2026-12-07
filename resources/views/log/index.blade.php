@extends('main')

@section('content')
@include('partials.auditoria-estilos')
@php
    use App\Support\Auditoria;
    $nomeDia = function ($data) {
        if ($data->isToday()) return 'Hoje';
        if ($data->isYesterday()) return 'Ontem';
        return $data->locale('pt_BR')->translatedFormat('l, d \d\e F \d\e Y');
    };
    $temFiltro = collect($filtros)->filter(fn ($v) => filled($v))->isNotEmpty();
    $tiposOrdenados = collect(Auditoria::MODELOS)->sortBy(fn ($m) => $m[0]);
@endphp
<style>
    .log-resumo { display: flex; gap: .75rem; flex-wrap: wrap; }
    .log-resumo .log-num { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: .5rem; padding: .45rem .9rem; min-width: 130px; }
    .log-resumo .log-num strong { display: block; font-size: 1.35rem; line-height: 1.1; color: #212529; }
    .log-resumo .log-num span { font-size: .75rem; color: #6c757d; text-transform: uppercase; letter-spacing: .04em; }
    .log-filtros label { font-size: .75rem; color: #6c757d; margin-bottom: .1rem; }
</style>

<div class="card shadow-sm">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 mb-0 text-dark"><i class="fas fa-history"></i> Log</h1>
            <div class="log-resumo">
                <div class="log-num"><strong>{{ $resumo['hoje'] }}</strong><span>mudanças hoje</span></div>
                <div class="log-num"><strong>{{ $resumo['pessoasHoje'] }}</strong><span>pessoas hoje</span></div>
                <div class="log-num"><strong>{{ $resumo['semana'] }}</strong><span>últimos 7 dias</span></div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">Tudo que foi criado, alterado ou excluído no sistema: equipamentos, redes, portas de patch panel e de switch, patch cords, APs, posições nas plantas e o resto. Passe o mouse sobre a hora para ver a data completa e o IP de quem fez.</p>

        <form method="GET" action="{{ route('log.index') }}" class="log-filtros mb-3">
            @if(!empty($filtros['registro']))<input type="hidden" name="registro" value="{{ $filtros['registro'] }}">@endif
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="f-tipo">O quê</label>
                    <select class="form-select form-select-sm" id="f-tipo" name="tipo">
                        <option value="">Tudo</option>
                        @foreach($tiposOrdenados as $classe => [$nome, $icone])
                            <option value="{{ $classe }}" @selected(($filtros['tipo'] ?? '') === $classe)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="f-usuario">Quem</label>
                    <select class="form-select form-select-sm" id="f-usuario" name="usuario">
                        <option value="">Todos</option>
                        @foreach($usuarios as $u)
                            <option value="{{ $u->id }}" @selected((int) ($filtros['usuario'] ?? 0) === $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="f-acao">Ação</label>
                    <select class="form-select form-select-sm" id="f-acao" name="acao">
                        <option value="">Todas</option>
                        <option value="created" @selected(($filtros['acao'] ?? '') === 'created')>Criou</option>
                        <option value="updated" @selected(($filtros['acao'] ?? '') === 'updated')>Alterou</option>
                        <option value="deleted" @selected(($filtros['acao'] ?? '') === 'deleted')>Excluiu</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="f-de">De</label>
                    <input type="date" class="form-control form-control-sm" id="f-de" name="de" value="{{ $filtros['de'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label for="f-ate">Até</label>
                    <input type="date" class="form-control form-control-sm" id="f-ate" name="ate" value="{{ $filtros['ate'] ?? '' }}">
                </div>
                <div class="col-md-9">
                    <label for="f-q">Contém o texto</label>
                    <input type="search" class="form-control form-control-sm" id="f-q" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="MAC, IP, patrimônio, nome...">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary btn-sm flex-grow-1"><i class="fas fa-filter"></i> Filtrar</button>
                    @if($temFiltro)<a href="{{ route('log.index') }}" class="btn btn-outline-secondary btn-sm">Limpar</a>@endif
                </div>
            </div>
            @if(!empty($filtros['registro']))
                <div class="small mt-2">
                    <span class="aud-tipo"><i class="fas {{ Auditoria::icone($filtros['tipo'] ?? null) }}"></i>{{ Auditoria::nomeModelo($filtros['tipo'] ?? null) }} #{{ $filtros['registro'] }}</span>
                    só as mudanças deste registro · <a href="{{ route('log.index', collect($filtros)->except('registro')->filter()->all()) }}">ver todos</a>
                </div>
            @endif
        </form>

        <p class="small text-muted mb-2">{{ number_format($audits->total(), 0, ',', '.') }} registro(s){{ $temFiltro ? ' com estes filtros' : '' }}.</p>

        @if($audits->isEmpty())
            <div class="alert alert-info mb-0">Nenhuma mudança encontrada.</div>
        @else
            <div class="aud-lista">
                @php $diaAtual = null; @endphp
                @foreach($audits as $audit)
                    @php $dia = $audit->created_at?->toDateString(); @endphp
                    @if($dia !== $diaAtual)
                        <div class="aud-dia">{{ $audit->created_at ? $nomeDia($audit->created_at) : 'Sem data' }}</div>
                        @php $diaAtual = $dia; @endphp
                    @endif
                    @include('partials.auditoria-item', ['audit' => $audit])
                @endforeach
            </div>
            <div class="mt-3">{{ $audits->links() }}</div>
        @endif
    </div>
</div>
@endsection
