{{--
    Interfaces de rede do equipamento: a principal (MAC/IP/rede do próprio equipamento) e as
    adicionais (outros MACs, ex.: Wi-Fi), cada uma com IP fixo no DHCP.
--}}
@php
    $podeEditar = auth()->user()?->can('update', $equipamento);
    $erros = $errors->getBag('interface');
@endphp
<div class="card mt-3" id="interfaces">
    <div class="card-header"><strong><i class="fas fa-network-wired"></i> Interfaces de rede</strong>
        <small class="text-muted">· cada MAC address do equipamento (cabo, Wi-Fi...) com o seu IP</small></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Interface</th><th>MAC address</th><th>Rede</th><th>IP</th><th style="width: 110px;"></th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Principal</td>
                        <td><code>{{ $equipamento->macaddress }}</code></td>
                        <td>{{ $equipamento->rede?->rotulo ?? '—' }}</td>
                        <td>{!! $equipamento->ip ? '<strong>' . e($equipamento->ip) . '</strong>' : '<span class="badge badge-warning">sem IP</span>' !!}</td>
                        <td class="small text-muted">no cadastro acima</td>
                    </tr>
                    @foreach($equipamento->interfaces as $interface)
                        @php $errosI = $errors->getBag('interface' . $interface->id); @endphp
                        <tr>
                            <td>{{ $interface->nome ?: '—' }}</td>
                            <td><code>{{ $interface->macaddress }}</code></td>
                            <td>{{ $interface->rede?->rotulo ?? '—' }}</td>
                            <td>{!! $interface->ip ? '<strong>' . e($interface->ip) . '</strong>' : '<span class="badge badge-warning">sem IP</span> <small class="text-muted">(equipamento desativado)</small>' !!}</td>
                            <td>
                                @if($podeEditar)
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-warning btn-sm" title="Editar" onclick="document.getElementById('editar-interface-{{ $interface->id }}').classList.toggle('d-none')"><i class="fas fa-pen"></i></button>
                                        <form action="{{ route('interfaces.destroy', $interface) }}" method="POST">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm" title="Remover" data-confirm="Remover a interface {{ $interface->macaddress }}? Ela sai do DHCP{{ $interface->ip ? ' e o IP ' . $interface->ip . ' fica livre' : '' }}." onclick="return confirm(this.dataset.confirm)"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                        @if($podeEditar)
                            <tr id="editar-interface-{{ $interface->id }}" class="{{ $errosI->any() ? '' : 'd-none' }}">
                                <td colspan="5" class="bg-light">
                                    @include('equipamentos.partials.interface-form', [
                                        'acao' => route('interfaces.update', $interface), 'metodo' => 'PUT',
                                        'valores' => $errosI->any() ? old() : $interface->only('nome', 'macaddress', 'rede_id', 'ip'),
                                        'erros' => $errosI, 'botao' => 'Salvar', 'interface' => $interface,
                                    ])
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($podeEditar)
            <div class="p-3 border-top">
                @if($equipamento->ativo)
                    <div class="small fw-bold mb-2"><i class="fas fa-plus"></i> Adicionar interface (outro MAC address do mesmo equipamento)</div>
                    @include('equipamentos.partials.interface-form', [
                        'acao' => route('interfaces.store', $equipamento), 'metodo' => 'POST',
                        'valores' => $erros->any() ? old() : ['nome' => 'Wi-Fi'],
                        'erros' => $erros, 'botao' => 'Adicionar', 'interface' => null,
                    ])
                @else
                    <small class="text-muted">Ative o equipamento para adicionar interfaces.</small>
                @endif
            </div>
        @endif
    </div>
</div>

@if($podeEditar)
<style>
    .form-interface .if-mac { font-family: SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: .04em; text-transform: uppercase; }
    .form-interface .if-ip.if-sugerido { background-color: #eef7ff; }
</style>
<script>
// Formulários de interface: MAC normalizado, próximo IP livre ao escolher a rede e verificação do IP digitado
// (mesmas regras do cadastro do equipamento, via equipamentos.proximo-ip e equipamentos.verificar-ip).
(function () {
    const URL_PROXIMO = @json(route('equipamentos.proximo-ip'));
    const URL_VERIFICAR = @json(route('equipamentos.verificar-ip'));

    document.querySelectorAll('.form-interface').forEach(function (form) {
        const mac = form.querySelector('.if-mac');
        const rede = form.querySelector('.if-rede');
        const ip = form.querySelector('.if-ip');
        const ajuda = form.querySelector('.if-ajuda');
        const interfaceId = form.dataset.interface || null;
        const redeOriginal = form.dataset.redeOriginal || null;
        const ipOriginal = form.dataset.ipOriginal || null;
        let sugestao = null, verificacao = 0, timer = null;

        // ---- MAC: aceita 00-45-8a..., 0045.8aaa.9088 ou 00458aaa9088 e escreve 00:45:8A:AA:90:88
        function normalizarMac() {
            const hex = mac.value.replace(/[^0-9a-f]/gi, '').toUpperCase();
            if (hex.length === 12) mac.value = hex.match(/.{2}/g).join(':');
            else mac.value = mac.value.toUpperCase();
        }
        mac.addEventListener('blur', normalizarMac);
        mac.addEventListener('paste', () => setTimeout(normalizarMac, 0));
        form.addEventListener('submit', normalizarMac);

        // estado: null (neutro), 'livre' ou 'ocupado'; link: {rotulo, url} de quem já usa o IP
        function mostrar(texto, estado = null, link = null, sugerido = false) {
            ip.classList.toggle('if-sugerido', sugerido);
            ip.classList.toggle('is-valid', estado === 'livre' && !sugerido);
            ip.classList.toggle('is-invalid', estado === 'ocupado');
            ajuda.className = 'if-ajuda ' + (estado === 'ocupado' ? 'text-danger' : estado === 'livre' ? 'text-success' : 'text-muted');
            ajuda.textContent = '';
            if (estado) {
                const icone = document.createElement('i');
                icone.className = 'fas ' + (estado === 'livre' ? 'fa-check-circle' : 'fa-exclamation-triangle') + ' mr-1';
                ajuda.appendChild(icone);
            }
            ajuda.appendChild(document.createTextNode(texto));
            if (link) {
                const a = document.createElement('a');
                a.href = link.url;
                a.target = '_blank';
                a.className = 'ml-1';
                a.textContent = 'ver equipamento';
                ajuda.appendChild(a);
            }
        }
        function marcar(...args) {
            verificacao++;              // descarta respostas de verificações anteriores
            clearTimeout(timer);
            mostrar(...args);
        }

        // ---- Rede escolhida: preenche o próximo IP livre (ou devolve o IP original da interface)
        async function consultarRede() {
            sugestao = null;
            if (!rede.value) {
                ip.value = '';
                ip.placeholder = 'escolha a rede';
                return marcar('Ao escolher a rede, o próximo IP livre é sugerido.');
            }
            if (redeOriginal && rede.value === redeOriginal && ipOriginal) {
                ip.value = ipOriginal;
                return marcar('IP atual desta interface nesta rede.');
            }
            ip.placeholder = 'buscando…';
            try {
                const r = await fetch(`${URL_PROXIMO}?rede_id=${encodeURIComponent(rede.value)}`, { headers: { 'Accept': 'application/json' } });
                if (!r.ok) throw new Error();
                const d = await r.json();
                sugestao = d.ip;
                ip.placeholder = d.ip || 'sem IP livre';
                if (d.ip) {
                    ip.value = d.ip;
                    marcar(`Próximo IP livre da rede (${d.livres.toLocaleString('pt-BR')} livre(s)). Dá para trocar por outro livre da faixa ${d.faixa}.`, 'livre', null, true);
                } else {
                    ip.value = '';
                    marcar('Esta rede não tem mais IPs livres.', 'ocupado');
                }
            } catch (e) {
                ip.placeholder = 'automático';
                marcar('Não foi possível consultar a rede agora. Em branco, o próximo IP livre é usado ao salvar.');
            }
        }
        rede.addEventListener('change', consultarRede);

        // ---- IP digitado: confere no servidor se é da faixa e se está livre
        async function verificarIp() {
            const n = ++verificacao;
            const valor = ip.value.trim();
            if (!rede.value) return mostrar('Escolha a rede primeiro.');
            if (redeOriginal && rede.value === redeOriginal && valor === ipOriginal) return mostrar('IP atual desta interface nesta rede.');
            if (valor && !/^\d{1,3}(\.\d{1,3}){3}$/.test(valor)) return mostrar('Digite o IP completo, ex.: 10.84.0.50');
            mostrar('Verificando…');
            try {
                const params = new URLSearchParams({ rede_id: rede.value, ip: valor });
                if (interfaceId) params.set('ignorar_interface', interfaceId);
                const r = await fetch(`${URL_VERIFICAR}?${params}`, { headers: { 'Accept': 'application/json' } });
                if (!r.ok) throw new Error();
                const d = await r.json();
                if (n !== verificacao) return;      // já digitou outra coisa
                if (!valor) return mostrar(d.motivo);
                mostrar(d.motivo, d.livre ? 'livre' : 'ocupado', d.ocupante || null, valor === sugestao);
            } catch (e) {
                if (n === verificacao) mostrar('Não foi possível verificar o IP agora; ele é conferido ao salvar.');
            }
        }
        ip.addEventListener('input', () => {
            ip.classList.remove('if-sugerido');
            clearTimeout(timer);
            timer = setTimeout(verificarIp, 350);
        });
        // impede salvar com IP sabidamente ocupado
        form.addEventListener('submit', (ev) => {
            if (ip.classList.contains('is-invalid') && ajuda.classList.contains('text-danger')) {
                ev.preventDefault();
                ip.focus();
            }
        });
    });
})();
</script>
@endif
