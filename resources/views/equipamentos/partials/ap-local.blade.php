{{-- Onde o AP fica: prédio e planta, logo abaixo do tipo de AP. Admin edita; administrador de rede só vê. --}}
@php
    $ap = $equipamento->exists ? $equipamento->ap : null;
    $predioAtual = (string) old('ap.predio_id', $ap?->predio_id);
    $plantaAtual = (string) old('ap.planta_id', $ap?->planta_id);
    $montagemAtual = old('ap.montagem', $ap?->montagem ?: 'teto');
@endphp
@if($ligacao)
    <input type="hidden" name="ap_form" value="1">
    <div class="mt-3">
        <label for="ap_predio_id"><i class="fas fa-building text-muted"></i> Prédio <span class="text-muted font-weight-normal">(opcional: onde o AP fica)</span></label>
        <select name="ap[predio_id]" id="ap_predio_id" class="form-control @error('ap.predio_id') is-invalid @enderror">
            <option value="">— ainda sem prédio —</option>
            @foreach($predios as $p)
                <option value="{{ $p->id }}" @selected($predioAtual === (string) $p->id)>{{ $p->nome }}</option>
            @endforeach
        </select>
        @error('ap.predio_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <small class="text-muted d-block">
            @if($ap) Deixar sem prédio tira o AP do prédio (e do mapa de cobertura). @else Com o prédio, escolha a planta. @endif
        </small>
    </div>
    <div class="mt-3" id="ap-grupo-planta">
        <label for="ap_planta_id"><i class="fas fa-map text-muted"></i> Planta <span class="text-muted font-weight-normal">(opcional: andar onde o AP fica)</span></label>
        <select name="ap[planta_id]" id="ap_planta_id" class="form-control @error('ap.planta_id') is-invalid @enderror">
            <option value="">— ainda sem planta —</option>
            @foreach($plantasAp as $pl)
                <option value="{{ $pl->id }}" data-predio="{{ $pl->predio_id }}" @selected($plantaAtual === (string) $pl->id)>{{ $pl->name }}</option>
            @endforeach
        </select>
        @error('ap.planta_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <small class="text-muted d-block">
            @if($ap?->posicionado())
                Já posicionado nesta planta. Trocar de planta coloca o AP no centro da nova.
            @else
                Ao salvar, o AP aparece no centro da planta, no mapa de cobertura: arraste até o lugar dele.
            @endif
        </small>
    </div>
    <div class="mt-3" id="ap-grupo-montagem">
        <label class="d-block mb-1"><i class="fas fa-broadcast-tower text-muted"></i> Antena instalada no</label>
        @foreach(\App\Models\Ap::MONTAGENS as $valor => $nome)
            <div class="custom-control custom-radio custom-control-inline">
                <input type="radio" class="custom-control-input" id="ap_montagem_{{ $valor }}" name="ap[montagem]" value="{{ $valor }}" @checked($montagemAtual === $valor)>
                <label class="custom-control-label" for="ap_montagem_{{ $valor }}">{{ $nome }}</label>
            </div>
        @endforeach
        @error('ap.montagem')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <small class="text-muted d-block mt-1">Canais, potência, altura e direção ficam no AP (aba Wi-Fi do prédio / mapa de cobertura).</small>

    @push('ligacao-js')
    <script>
    (function () {
        // a planta só aparece (e só vai no formulário) com o prédio escolhido; na lista, só as plantas do prédio
        const predio = document.getElementById('ap_predio_id'), planta = document.getElementById('ap_planta_id');
        const grupo = document.getElementById('ap-grupo-planta');
        const montagem = document.getElementById('ap-grupo-montagem');
        function atualizar() {
            const com = !!predio.value && !predio.disabled;
            grupo.style.display = com ? '' : 'none';
            planta.disabled = !com;
            // a montagem é do AP no prédio: só com prédio
            montagem.style.display = com ? '' : 'none';
            montagem.querySelectorAll('input').forEach(i => i.disabled = !com);
            for (const o of planta.options) {
                if (!o.value) continue;
                const serve = o.dataset.predio === predio.value;
                o.hidden = o.disabled = !serve;
                if (!serve && o.selected) planta.value = '';
            }
        }
        window.atualizarApPlanta = atualizar;
        (window.jQuery ? jQuery(predio).on('change', atualizar) : predio.addEventListener('change', atualizar));
        atualizar();
    })();
    </script>
    @endpush
@else
    @if($ap)
        <div class="mt-2 small"><i class="fas fa-building text-muted"></i> {{ $ap->predio?->nome }}@if($ap->planta) · planta <strong>{{ $ap->planta->name }}</strong>@endif
            · antena no {{ mb_strtolower(\App\Models\Ap::MONTAGENS[$ap->montagem] ?? $ap->montagem) }}</div>
    @else
        <div class="mt-2 small text-muted">Ainda não está em nenhum prédio.</div>
    @endif
@endif
