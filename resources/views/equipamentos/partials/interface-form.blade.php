{{-- Formulário de interface adicional: $acao, $metodo, $valores, $erros (MessageBag), $botao; usa $redes --}}
<form action="{{ $acao }}" method="POST" class="row g-2 align-items-start">
    @csrf
    @if($metodo !== 'POST') @method($metodo) @endif
    @foreach($erros->get('interface') as $msg)
        <div class="col-12"><div class="alert alert-danger py-1 mb-0 small">{{ $msg }}</div></div>
    @endforeach
    <div class="col-md-2">
        <input type="text" name="nome" class="form-control form-control-sm @if($erros->has('nome')) is-invalid @endif"
               value="{{ $valores['nome'] ?? '' }}" placeholder="Nome (ex.: Wi-Fi)" maxlength="100" aria-label="Nome da interface">
        @if($erros->has('nome'))<div class="invalid-feedback">{{ $erros->first('nome') }}</div>@endif
    </div>
    <div class="col-md-3">
        <input type="text" name="macaddress" class="form-control form-control-sm @if($erros->has('macaddress')) is-invalid @endif"
               value="{{ $valores['macaddress'] ?? '' }}" placeholder="MAC: 00:45:8A:AA:90:88" maxlength="17" autocomplete="off" required aria-label="MAC address">
        @if($erros->has('macaddress'))<div class="invalid-feedback">{{ $erros->first('macaddress') }}</div>@endif
    </div>
    <div class="col-md-4">
        <select name="rede_id" class="form-control form-control-sm @if($erros->has('rede_id')) is-invalid @endif" required aria-label="Rede">
            <option value="">— rede —</option>
            @foreach($redes as $rede)
                <option value="{{ $rede->id }}" @selected((string) ($valores['rede_id'] ?? '') === (string) $rede->id)>{{ $rede->rotulo }}</option>
            @endforeach
        </select>
        @if($erros->has('rede_id'))<div class="invalid-feedback">{{ $erros->first('rede_id') }}</div>@endif
    </div>
    <div class="col-md-2">
        <input type="text" name="ip" class="form-control form-control-sm @if($erros->has('ip')) is-invalid @endif"
               value="{{ $valores['ip'] ?? '' }}" placeholder="IP (vazio = próximo livre)" aria-label="IP">
        @if($erros->has('ip'))<div class="invalid-feedback">{{ $erros->first('ip') }}</div>@endif
    </div>
    <div class="col-md-1">
        <button class="btn btn-success btn-sm w-100">{{ $botao }}</button>
    </div>
</form>
