@extends('main')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Editar Planta Baixa: {{ $planta->name }}</h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ route('plantas.update', ['planta' => $planta]) }}">
            @csrf
            @method('PUT')

            <input type="hidden" name="predio_id" value="{{ $planta->predio_id }}">

            <!-- Campo: Nome da Planta -->
            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">Nome da Planta *</label>
                <input type="text" 
                       id="name" 
                       name="name" 
                       class="form-control" 
                       placeholder="Ex: Pavimento Térreo, Subsolo 1..." 
                       value="{{ old('name', $planta->name) }}" 
                       required>
            </div>

            <!-- Campo: Upload de Arquivo SVG (Opcional na edição) -->
            <div class="mb-3">
                <label for="planta" class="form-label fw-semibold">Substituir Arquivo SVG (Opcional)</label>
                <input type="file" 
                       id="planta" 
                       name="planta" 
                       accept=".svg" 
                       class="form-control">
                <div class="form-text">
                    Arquivo atual: <strong>{{ $planta->original_name ?? 'SVG anexado' }}</strong>.
                    Deixe em branco se desejar mantê-lo.
                </div>
            </div>
            @if($relatorios->isNotEmpty())
                <div class="mb-4">
                    <h6 class="fw-bold mb-1">Relatórios de obra desta planta</h6>
                    <ul class="mb-0 small">
                        @foreach($relatorios as $r)
                            <li><a href="{{ route('relatorios-obra.edit', $r) }}">{{ $r->titulo }}</a>
                                @if($r->ativo)<span class="badge badge-success">ativo (público)</span>@else<span class="badge badge-secondary">desativado</span>@endif</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <p class="small text-muted">Para mostrar parte desta planta (salas, pontos, eletrocalhas) a quem vai fazer uma obra, crie um
                <a href="{{ route('relatorios-obra.create', ['planta' => $planta->id]) }}">relatório de obra</a>.</p>

            <!-- Ações -->
            <div class="d-flex justify-content-end align-items-center gap-2">
                <a href="{{ route('plantas.index', ['predio' => $planta->predio_id]) }}" class="btn btn-secondary">
                    Cancelar
                </a>
                <button type="submit" class="btn btn-success px-4">
                    <i class="bi bi-check-lg me-1"></i> Salvar Alterações
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
