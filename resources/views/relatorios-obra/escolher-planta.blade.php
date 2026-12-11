@extends('main')

@section('content')
<div class="card mt-3" style="max-width: 640px;">
    <div class="card-header bg-usp"><h5 class="mb-0 text-dark"><i class="fas fa-hard-hat"></i> Novo relatório de obra — 1. Planta</h5></div>
    <div class="card-body">
        @if($plantas->isEmpty())
            <div class="alert alert-info mb-0">Nenhuma planta cadastrada. Envie a planta pelo cadastro do prédio primeiro.</div>
        @else
            <form method="GET" action="{{ route('relatorios-obra.create') }}">
                <div class="form-group">
                    <label for="planta" class="font-weight-bold">Planta onde será a obra</label>
                    <select name="planta" id="planta" class="form-control" required>
                        <option value="">Escolha…</option>
                        @foreach($plantas as $predio => $lista)
                            <optgroup label="{{ $predio }}">
                                @foreach($lista as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <small class="form-text text-muted">No próximo passo você escolhe as salas, os pontos e a infraestrutura que entram no relatório.</small>
                </div>
                <a href="{{ request('predio') ? route('predios.relatorios-obra', ['predio' => request('predio')]) : route('predios.index') }}" class="btn btn-secondary">Cancelar</a>
                <button class="btn btn-primary">Continuar <i class="fas fa-arrow-right"></i></button>
            </form>
        @endif
    </div>
</div>
@endsection
