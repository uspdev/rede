{{--
    Ligação física do equipamento: porta de patch panel (tomada) e/ou porta de switch.
    Admin edita ($ligacao com as listas); administrador de rede só vê.
    Ligado no patch panel, a porta do switch é a do patch cord; trocar a porta do switch aqui move o patch cord.
--}}
@php
    $atual = $equipamento->exists ? $equipamento->portaSwitch() : ['switch' => null, 'porta' => null, 'via' => null];
    $ppAtual = (string) old('pp_id', $equipamento->patch_panel_id);
    $ppPortaAtual = (string) old('pp_porta', $equipamento->porta_patch_panel);
    $swAtual = (string) old('sw_id', $atual['switch']?->id);
    $swPortaAtual = (string) old('sw_porta', $atual['porta']);
@endphp

<div class="eq-secao mt-4"><i class="fas fa-ethernet"></i> Ligação física</div>

@if($ligacao)
    <input type="hidden" name="ligacao" value="1">
    <div class="row g-3">
        <div class="col-12">
            <label for="pp_id">Patch panel <span class="text-muted font-weight-normal">(tomada da sala)</span></label>
            <div class="d-flex gap-2">
                <select name="pp_id" id="pp_id" class="form-control @error('pp_id') is-invalid @enderror" style="flex: 1;">
                    <option value="">— não ligado em patch panel —</option>
                    @foreach(collect($ligacao['patchPanels'])->groupBy('local') as $local => $lista)
                        <optgroup label="{{ $local ?: 'sem rack' }}">
                            @foreach($lista as $p)
                                <option value="{{ $p['id'] }}" data-predio="{{ $p['predio'] }}" @selected($ppAtual === (string) $p['id'])>Patch panel {{ $p['nome'] }} ({{ $p['prefixo'] }}-1 a {{ $p['portas'] }})</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <select name="pp_porta" id="pp_porta" class="form-control @error('pp_porta') is-invalid @enderror" style="width: 46%;"></select>
            </div>
            @error('pp_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @error('pp_porta')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label for="sw_id">Switch</label>
            <div class="d-flex gap-2">
                <select name="sw_id" id="sw_id" class="form-control @error('sw_id') is-invalid @enderror" style="flex: 1;">
                    <option value="">— nenhum —</option>
                    @foreach(collect($ligacao['switches'])->groupBy('local') as $local => $lista)
                        <optgroup label="{{ $local ?: 'sem rack' }}">
                            @foreach($lista as $s)
                                <option value="{{ $s['id'] }}" data-predio="{{ $s['predio'] }}" @selected($swAtual === (string) $s['id'])>{{ $s['nome'] }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <select name="sw_porta" id="sw_porta" class="form-control @error('sw_porta') is-invalid @enderror" style="width: 46%;"></select>
            </div>
            @error('sw_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @error('sw_porta')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    </div>
    <div id="lig-filtro" class="small text-muted mt-1" style="display: none;"></div>
    <div id="lig-resumo" class="small mt-2 p-2 rounded" style="background: #f8f9fb; border: 1px solid #e3e7ee;"></div>

    @push('ligacao-js')
    <script>
    (function () {
        const D = @json($ligacao);
        const INICIAL = { pp: @json($ppAtual), ppPorta: @json($ppPortaAtual), sw: @json($swAtual), swPorta: @json($swPortaAtual) };
        const $ = id => document.getElementById(id);
        const pp = $('pp_id'), ppPorta = $('pp_porta'), sw = $('sw_id'), swPorta = $('sw_porta'), resumo = $('lig-resumo');
        const PP = Object.fromEntries(D.patchPanels.map(p => [String(p.id), p]));
        const SW = Object.fromEntries(D.switches.map(s => [String(s.id), s]));
        const cabos = D.cabos || {}, ocupadas = D.ocupadas || {}, salas = D.salas || {};
        const nomeSW = id => SW[id]?.nome || '?';
        // porta do patch panel no formato TR1-A-2-5
        const rotuloPP = (id, porta) => `${PP[id]?.prefixo || '?'}-${porta}`;
        const esc = t => String(t).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

        function opcoes(sel, total, rotulo, bloqueada, valor) {
            sel.innerHTML = '';
            sel.disabled = !total;
            sel.appendChild(new Option(total ? 'porta…' : '—', ''));
            for (let i = 1; i <= total; i++) {
                const o = new Option(rotulo(i), String(i));
                o.disabled = bloqueada(i);
                sel.appendChild(o);
            }
            sel.value = valor && !sel.querySelector(`option[value="${valor}"]`)?.disabled ? String(valor) : '';
        }

        // portas do patch panel: sala, patch cord e quem está ocupando
        function montarPortasPP(valor) {
            const id = pp.value, total = PP[id]?.portas || 0;
            opcoes(ppPorta, total, i => {
                const k = `pp${id}:${i}`, partes = [rotuloPP(id, i)];
                if (salas[k]) partes.push(salas[k]);
                if (cabos[k]) partes.push(`↔ ${nomeSW(cabos[k][0])}:${cabos[k][1]}`);
                if (ocupadas[k]) partes.push(`com ${ocupadas[k]}`);
                return partes.join(' · ');
            }, i => !!ocupadas[`pp${id}:${i}`], valor);
        }

        // portas do switch: livres, a do patch cord desta porta do patch panel, ou bloqueadas
        function montarPortasSW(valor) {
            const id = sw.value, total = SW[id]?.portas || 0;
            const meuCabo = pp.value && ppPorta.value ? `pp${pp.value}:${ppPorta.value}` : null;
            opcoes(swPorta, total, i => {
                const k = `sw${id}:${i}`, partes = [String(i)];
                const c = cabos[k];
                if (c) partes.push(`patch cord ↔ ${rotuloPP(c[0], c[1])}`);
                if (ocupadas[k]) partes.push(`com ${ocupadas[k]}`);
                return partes.join(' · ');
            }, i => {
                const k = `sw${id}:${i}`, c = cabos[k];
                if (ocupadas[k]) return true;
                // porta com patch cord de OUTRA porta de patch panel não serve (a deste pode)
                return !!c && `pp${c[0]}:${c[1]}` !== meuCabo;
            }, valor);
        }

        // ao escolher a porta do patch panel, o switch vem do patch cord dela
        function seguirCabo() {
            const c = pp.value && ppPorta.value ? cabos[`pp${pp.value}:${ppPorta.value}`] : null;
            sw.value = c ? String(c[0]) : '';
            montarPortasSW(c ? c[1] : '');
            atualizarResumo();
            if (typeof filtrarPorPredio === 'function') filtrarPorPredio();
        }

        function atualizarResumo() {
            const temPP = pp.value && ppPorta.value, temSW = sw.value && swPorta.value;
            const cabo = temPP ? cabos[`pp${pp.value}:${ppPorta.value}`] : null;
            const ppTxt = temPP ? `<strong>${esc(rotuloPP(pp.value, ppPorta.value))}</strong>` : '';
            const swTxt = temSW ? `<strong>${esc(nomeSW(sw.value))}</strong> porta <strong>${swPorta.value}</strong>` : '';
            let html;
            if (pp.value && !ppPorta.value) {
                html = '<span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Escolha a porta do patch panel.</span>';
            } else if (temPP && cabo && temSW && String(cabo[0]) === sw.value && String(cabo[1]) === swPorta.value) {
                html = `<i class="fas fa-link text-success"></i> Equipamento → ${ppTxt} → patch cord → ${swTxt}.`;
            } else if (temPP && cabo && temSW) {
                html = `<i class="fas fa-exchange-alt text-primary"></i> Ao salvar, o <strong>patch cord</strong> de ${ppTxt} sai da porta ${cabo[1]} de ${esc(nomeSW(cabo[0]))} e passa para ${swTxt}.`;
            } else if (temPP && cabo && !sw.value) {
                html = `<i class="fas fa-unlink text-danger"></i> Ao salvar, o <strong>patch cord</strong> entre ${ppTxt} e a porta ${cabo[1]} de ${esc(nomeSW(cabo[0]))} será <strong>removido</strong>.`;
            } else if (temPP && !cabo && temSW) {
                html = `<i class="fas fa-plus-circle text-primary"></i> Ao salvar, será criado o <strong>patch cord</strong> ${ppTxt} → ${swTxt}.`;
            } else if (temPP) {
                html = `<i class="fas fa-plug text-muted"></i> Equipamento → ${ppTxt}. Essa porta ainda não tem patch cord para switch.`;
            } else if (temSW) {
                html = `<i class="fas fa-plug text-muted"></i> Ligado <strong>direto</strong> no switch: ${swTxt}.`;
            } else if (sw.value) {
                html = '<span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Escolha a porta do switch.</span>';
            } else {
                html = '<span class="text-muted">Sem ligação física registrada.</span>';
            }
            resumo.innerHTML = html;
        }

        // Só patch panels e switches nos prédios da rede escolhida. Rede sem prédio (ou nenhuma rede): nenhum.
        // O que já está escolhido continua na lista, para não perder a ligação ao salvar.
        const redeSel = document.getElementById('rede_id'), filtro = $('lig-filtro');
        const prediosRede = D.prediosRede || {};
        function filtrarPorPredio() {
            const predios = (redeSel && prediosRede[redeSel.value]) || [];
            [pp, sw].forEach(sel => {
                sel.querySelectorAll('optgroup').forEach(g => {
                    let visiveis = 0;
                    g.querySelectorAll('option').forEach(o => {
                        const ok = o.selected || predios.includes(Number(o.dataset.predio));
                        o.hidden = !ok; o.disabled = !ok;
                        if (ok) visiveis++;
                    });
                    g.hidden = visiveis === 0;
                });
            });
            filtro.style.display = '';
            filtro.innerHTML = !redeSel || !redeSel.value
                ? '<i class="fas fa-info-circle"></i> Escolha a rede para ver os patch panels e switches dos prédios dela.'
                : (predios.length
                    ? '<i class="fas fa-filter"></i> Mostrando só patch panels e switches dos prédios da rede escolhida.'
                    : '<i class="fas fa-exclamation-triangle text-warning"></i> A rede escolhida não tem prédio: associe prédios a ela no cadastro da rede para ligar o equipamento.');
        }
        if (redeSel) {
            if (window.jQuery) jQuery(redeSel).on('change', filtrarPorPredio); else redeSel.addEventListener('change', filtrarPorPredio);
        }

        pp.addEventListener('change', () => { montarPortasPP(''); seguirCabo(); filtrarPorPredio(); });
        ppPorta.addEventListener('change', seguirCabo);
        sw.addEventListener('change', () => { montarPortasSW(''); atualizarResumo(); filtrarPorPredio(); });
        swPorta.addEventListener('change', atualizarResumo);

        montarPortasPP(INICIAL.ppPorta);
        montarPortasSW(INICIAL.swPorta);
        atualizarResumo();
        filtrarPorPredio();
    })();
    </script>
    @endpush
@else
    {{-- administrador de rede: só vê --}}
    @if($equipamento->rack)
        <div class="mb-2"><i class="fas fa-server text-muted"></i> Rack <strong>{{ $equipamento->rack->nome }}</strong>
            <small class="text-muted">{{ collect([$equipamento->rack->predio?->nome, $equipamento->rack->telecomRoom?->nome])->filter()->join(' · ') }}</small></div>
    @endif
    @include('equipamentos.partials.ligacao-texto', ['equipamento' => $equipamento])
@endif
