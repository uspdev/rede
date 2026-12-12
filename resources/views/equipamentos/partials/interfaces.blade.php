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
                                        'erros' => $errosI, 'botao' => 'Salvar',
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
                        'erros' => $erros, 'botao' => 'Adicionar',
                    ])
                @else
                    <small class="text-muted">Ative o equipamento para adicionar interfaces.</small>
                @endif
            </div>
        @endif
    </div>
</div>
