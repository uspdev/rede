@extends('main')

@section('content')

<div class="card">
    <div class="card-header bg-usp">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="h4 mb-0 text-dark"> 
                <i class="fas fa-building"></i> {{ $predio->nome }}
            </h1>
            <div class="d-flex gap-2">
                @if($predio->plantas->isNotEmpty())
                    <a href="{{ route('predios.imprimir-plantas', ['predio' => $predio]) }}" target="_blank" class="btn btn-outline-dark">
                        <i class="fas fa-print"></i> Imprimir todas as plantas
                    </a>
                @endif
                <a href="{{ route('predios.relatorios-obra', ['predio' => $predio]) }}" class="btn btn-outline-dark">
                    <i class="fas fa-hard-hat"></i> Relatórios de obra
                </a>
                <a href="{{ route('home') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
            </div>
        </div>
    </div>
    
    <div class="card-body">
        @if($predio->descricao)
        <p><strong>Descrição:</strong> {{ $predio->descricao }}</p>
        @endif

        @foreach($predio->plantas as $planta)
            <div class="card mb-4 shadow-sm">
                <!-- Cabeçalho com as ações -->
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-secondary">{{ $planta->name }}</span>
                    <div>
                        <a href="{{ route('plantas.public', ['planta' => $planta]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> Ver Planta
                        </a>
                        <a href="{{ route('plantas.edit', ['planta' => $planta]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> Editar Planta
                        </a>
                        <a href="{{ route('salas.markers', ['planta' => $planta]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> Marcar Salas/Ambientes
                        </a>
                        <a href="{{ route('plantas.mark', ['planta' => $planta]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-network-wired"></i> Marcar pontos de rede
                        </a>
                        <a href="{{ route('plantas.percursos', ['planta' => $planta]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-route"></i> Infraestrutura
                        </a>
                        <a href="{{ route('plantas.escala', ['planta' => $planta]) }}" class="btn btn-primary btn-sm" title="Definir a escala real (dois pontos + distância) e medir">
                            <i class="fas fa-ruler-combined"></i> Escala{{ $planta->temEscala() ? '' : ' (definir)' }}
                        </a>
                        <a href="{{ route('plantas.wifi', ['planta' => $planta]) }}" class="btn btn-primary btn-sm" title="Posicionar APs e ver a cobertura Wi-Fi">
                            <i class="fas fa-wifi"></i> Wi-Fi
                        </a>
                        <a href="{{ route('relatorios-obra.create', ['planta' => $planta->id]) }}" class="btn btn-warning btn-sm" title="Mostrar parte desta planta (salas, pontos, eletrocalhas) para a empresa de uma obra">
                            <i class="fas fa-hard-hat"></i> Relatório de obra
                        </a>
                        <form action="{{ route('plantas.destroy', ['predio' => $planta->predio_id, 'planta' => $planta]) }}" method="post" class="d-inline">
                            @csrf
                            @method('delete')
                            <button type="submit" 
                                    onclick="return confirm('Tem certeza?');" 
                                    class="btn btn-danger btn-sm">
                                Deletar Planta
                            </button> 
                        </form>
                    </div>
                </div>

                <!-- Corpo do card com a Imagem e os Marcadores (Triângulos) -->
                <div class="card-body p-0">
                    <div style="position: relative; width: 100%; display: block;">
                        
                        <!-- Imagem da Planta -->
                        <img src="{{ route('plantas.show', ['predio' => $planta->predio_id, 'planta' => $planta]) }}"
                             class="img-fluid rounded" 
                             style="width: 100%; height: auto; display: block;" 
                             alt="Planta Baixa">

                        <!-- Eletrocalhas, canaletas e dutos -->
                        @include('plantas.partials.percursos', ['percursos' => $planta->percursos])

                        <!-- Marcadores da Planta (Triângulos e Nomes) -->
                        @include('plantas.partials.markers', ['markers' => $planta->markers])
                        @include('salas.partials.markers', ['salas' => $planta->salas])
                    </div>
                </div>
            </div>
        @endforeach
        @include('plantas.form')
    </div>
</div>

@endsection
