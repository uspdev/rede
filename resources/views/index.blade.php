@extends('main')

@section('content')


@if($prediosWifi->isNotEmpty())
<style>
    .wifi-home { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px; margin-bottom: 8px; }
    .wifi-card { border: 1px solid #e3e6ea; border-radius: 10px; overflow: hidden; background: #fff; display: flex; flex-direction: column; transition: box-shadow .15s, transform .15s; }
    .wifi-card:hover { box-shadow: 0 .5rem 1.2rem rgba(0,0,0,.12); transform: translateY(-2px); }
    .wifi-card .miniatura { display: block; height: 140px; background: #f8fafc center/contain no-repeat; border-bottom: 1px solid #eef0f2; position: relative; }
    .wifi-card .miniatura img { width: 100%; height: 100%; object-fit: contain; padding: 6px; }
    .wifi-card .miniatura .selo { position: absolute; right: 8px; top: 8px; background: #1d4ed8; color: #fff; border-radius: 999px; padding: 2px 9px; font-size: 12px; font-weight: 600; }
    .wifi-card .corpo { padding: 10px 12px; }
    .wifi-card .corpo h5 { font-size: 1rem; margin: 0 0 6px; }
    .wifi-card .corpo h5 a { color: inherit; text-decoration: none; }
    .wifi-card .plantas { display: flex; flex-wrap: wrap; gap: 4px; }
    .wifi-card .plantas a { font-size: 12px; border: 1px solid #cbd5e1; border-radius: 999px; padding: 1px 9px; text-decoration: none; color: #1e293b; }
    .wifi-card .plantas a:hover { background: #e0ecff; border-color: #0d6efd; }
</style>
<h4 class="mt-3 text-uppercase"><i class="fas fa-wifi"></i> Wi-Fi: cobertura por prédio</h4>
<p class="text-muted small mb-2">Clique num prédio ou numa planta para ver os access points, os nomes das salas e a cobertura estimada.</p>
<div class="wifi-home">
    @foreach($prediosWifi as $p)
        @php $primeira = $p->plantas->first(); @endphp
        <div class="wifi-card">
            <a class="miniatura" href="{{ route('wifi.publico', ['predio' => $p]) }}" title="Ver o Wi-Fi do prédio {{ $p->nome }}">
                <img src="{{ route('wifi.planta.imagem', ['planta' => $primeira]) }}" alt="Planta {{ $primeira->name }}" loading="lazy">
                <span class="selo"><i class="fas fa-wifi"></i> {{ $p->aps_count }} AP{{ $p->aps_count === 1 ? '' : 's' }}</span>
            </a>
            <div class="corpo">
                <h5><a href="{{ route('wifi.publico', ['predio' => $p]) }}">Prédio: {{ $p->nome }}</a></h5>
                <div class="plantas">
                    @foreach($p->plantas as $planta)
                        <a href="{{ route('wifi.publico', ['predio' => $p, 'planta' => $planta]) }}">{{ $planta->name }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>
<hr class="my-4">
@endif

<style>
    .rk-home { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; margin-bottom: 8px; }
    .rk-home .card { height: 100%; }
    .rk-home .rk-tr { display: block; font-size: 11px; font-weight: 600; color: #6c757d; text-transform: none; line-height: 1.2;
                      white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rk-home .rk-vazio { border: 1px dashed #cbd5e1; border-radius: .25rem; padding: 8px 12px; color: #6c757d; font-size: 13px; background: #fafbfc; }
</style>
@forelse($predios as $predio)
    <h4 class="mt-4 text-uppercase">Prédio: {{ $predio->nome }}</h4>

    @if($predio->telecomRooms->isEmpty())
        <div class="alert alert-info">Nenhuma Telecommunications Room cadastrada neste prédio.</div>
    @else
        {{-- racks lado a lado: acabaram os racks de uma TR, seguem os da próxima --}}
        <div class="rk-home">
            @foreach($predio->telecomRooms as $tr)
                @forelse($tr->racks as $rack)
                    <div class="card">
                        <div class="card-header bg-usp py-2 d-flex justify-content-between align-items-center" style="gap: 8px;">
                            <div style="min-width: 0;">
                                <span class="rk-tr" title="Telecommunications Room: {{ $tr->nome }}"><i class="fas fa-door-closed"></i> {{ $tr->nome }}</span>
                                @can('admin')
                                    <a href="{{ route('racks.show', ['rack' => $rack]) }}" class="text-dark" title="Gerenciar o rack {{ $rack->nome }}"><strong>Rack {{ $rack->nome }}</strong></a>
                                @else
                                    <strong class="text-dark">Rack {{ $rack->nome }}</strong>
                                @endcan
                            </div>
                            @can('admin')
                                <a href="{{ route('racks.show', ['rack' => $rack]) }}" class="btn btn-light btn-sm py-0 px-2 flex-shrink-0" title="Gerenciar o rack {{ $rack->nome }}">
                                    <i class="fas fa-cog"></i>
                                </a>
                            @endcan
                        </div>
                        <ul class="list-group list-group-flush">
                            @forelse($rack->networkSwitches as $switch)
                                <li class="list-group-item py-1">
                                    @can('admin')
                                        <a href="{{ route('switches.show', ['switch' => $switch]) }}">{{ $switch->hostname }}</a>
                                    @else
                                        {{ $switch->hostname }}
                                    @endcan
                                </li>
                            @empty
                                <li class="list-group-item py-1 text-muted">Sem switches</li>
                            @endforelse
                        </ul>
                    </div>
                @empty
                    <div class="rk-vazio">
                        <span class="rk-tr"><i class="fas fa-door-closed"></i> {{ $tr->nome }}</span>
                        Nenhum rack nesta TR.
                    </div>
                @endforelse
            @endforeach
        </div>
    @endif
@empty
    <div class="alert alert-info">Nenhum prédio cadastrado ainda.</div>
@endforelse

@if($obras->isNotEmpty())
<hr class="my-4">
<style>
    .obras-home { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 14px; margin-bottom: 8px; }
    .obra-card { border: 1px solid #e3e6ea; border-left: 5px solid #f59e0b; border-radius: 10px; background: #fff; padding: 12px 14px; display: flex; flex-direction: column; gap: 6px; transition: box-shadow .15s, transform .15s; }
    .obra-card:hover { box-shadow: 0 .5rem 1.2rem rgba(0,0,0,.12); transform: translateY(-2px); }
    .obra-card h5 { font-size: 1.05rem; margin: 0; }
    .obra-card h5 a { color: inherit; text-decoration: none; }
    .obra-card .local { font-size: 13px; color: #475569; }
    .obra-card .nums { font-size: 12px; color: #64748b; }
    .obra-card .acoes { display: flex; gap: 6px; margin-top: auto; }
</style>
<h4 class="mt-4 text-uppercase"><i class="fas fa-hard-hat"></i> Obras e reformas</h4>
<p class="text-muted small mb-2">Plantas com as salas, os pontos de rede e a infraestrutura (eletrocalhas, canaletas, dutos) de cada obra em andamento.</p>
<div class="obras-home">
    @foreach($obras as $obra)
        <div class="obra-card">
            <h5><a href="{{ route('obras.show', $obra) }}">{{ $obra->titulo }}</a></h5>
            <div class="local"><i class="fas fa-building"></i> {{ $obra->planta?->predio?->nome }} · {{ $obra->planta?->name }}@if($obra->empresa)<br><i class="fas fa-briefcase"></i> {{ $obra->empresa }}@endif</div>
            <div class="nums">{{ $obra->salas_count }} sala(s) · {{ $obra->pontos_count }} ponto(s)@if($obra->percursos_count) · {{ $obra->percursos_count }} trecho(s) de infraestrutura @endif · atualizado em {{ $obra->updated_at?->format('d/m/Y') }}</div>
            <div class="acoes">
                <a href="{{ route('obras.show', $obra) }}" class="btn btn-sm btn-primary"><i class="fas fa-map-marked-alt"></i> Ver planta</a>
                <a href="{{ route('obras.imprimir', $obra) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-file-pdf"></i> PDF</a>
            </div>
        </div>
    @endforeach
</div>
@endif

@endsection('content')