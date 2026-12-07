{{--
    Um item do histórico/log.
    $audit: OwenIt\Auditing\Models\Audit (com user e auditable carregados)
    $mostrarRegistro: mostra tipo e nome do registro (no log, sim; no histórico do próprio registro, não)
--}}
@php
    use App\Support\Auditoria;
    $mostrarRegistro = $mostrarRegistro ?? true;
    [$verbo, , $iconeEvento] = Auditoria::EVENTOS[$audit->event] ?? [$audit->event, 'secondary', 'fa-circle'];
    $usuario = $audit->user;
    $iniciais = $usuario ? collect(preg_split('/\s+/', trim($usuario->name)))->filter()->pipe(fn ($p) => mb_substr($p->first(), 0, 1) . ($p->count() > 1 ? mb_substr($p->last(), 0, 1) : '')) : null;
    $corAvatar = $usuario ? 'hsl(' . (($usuario->id * 47) % 360) . ', 52%, 44%)' : '#adb5bd';
    $linhas = Auditoria::mudancas($audit);
    $url = $mostrarRegistro ? Auditoria::url($audit) : null;
    $visiveis = 6;
    // alteração sem nada visível (ex.: número igual com outra formatação): não mostra
    $oculto = $audit->event === 'updated' && !$linhas;
@endphp
@unless($oculto)
<div class="aud-item aud-{{ $audit->event }}">
    <div class="aud-avatar" style="background: {{ $corAvatar }};" title="{{ $usuario?->name ?? 'Sistema' }}">
        @if($usuario){{ mb_strtoupper($iniciais) }}@else<i class="fas fa-cog"></i>@endif
    </div>
    <div class="aud-corpo">
        <div class="aud-cab">
            <span class="aud-quem">{{ $usuario?->name ?? 'Sistema' }}</span>
            <span class="aud-acao aud-acao-{{ $audit->event }}"><i class="fas {{ $iconeEvento }}"></i> {{ $verbo }}</span>
            @if($mostrarRegistro)
                <span class="aud-tipo"><i class="fas {{ Auditoria::icone($audit->auditable_type) }}"></i>{{ Auditoria::nomeModelo($audit->auditable_type) }}</span>
                @if($url)
                    <a href="{{ $url }}" class="aud-registro">{{ Auditoria::rotulo($audit) }}</a>
                @else
                    <span class="aud-registro {{ $audit->event === 'deleted' || !$audit->auditable ? 'aud-excluido' : '' }}"
                          title="{{ $audit->auditable ? '' : 'Registro excluído' }}">{{ Auditoria::rotulo($audit) }}</span>
                @endif
            @endif
            <span class="aud-hora" title="{{ $audit->created_at?->format('d/m/Y H:i:s') }}{{ $audit->ip_address ? ' · IP ' . $audit->ip_address : '' }}">
                {{ $audit->created_at?->format('H:i') }} · {{ $audit->created_at && $audit->created_at->diffInSeconds(now()) < 60 ? 'agora mesmo' : $audit->created_at?->locale('pt_BR')->diffForHumans() }}
            </span>
        </div>

        @if($linhas)
            @php
                $render = function ($linha) use ($audit) {
                    if ($audit->event === 'updated') {
                        return '<tr><td class="aud-campo">' . e($linha['campo']) . '</td>'
                            . '<td><span class="aud-antes px-1">' . ($linha['antes'] ?? '<span class="aud-vazio">vazio</span>') . '</span></td>'
                            . '<td class="aud-seta"><i class="fas fa-arrow-right"></i></td>'
                            . '<td><span class="aud-depois px-1">' . ($linha['depois'] ?? '<span class="aud-vazio">vazio</span>') . '</span></td></tr>';
                    }
                    $classe = $audit->event === 'deleted' ? 'aud-antes' : 'aud-neutro';
                    return '<tr><td class="aud-campo">' . e($linha['campo']) . '</td>'
                        . '<td colspan="3"><span class="' . $classe . ' px-1">' . ($linha['depois'] ?? $linha['antes']) . '</span></td></tr>';
                };
            @endphp
            <table class="aud-mudancas">
                @foreach(array_slice($linhas, 0, $visiveis) as $linha){!! $render($linha) !!}@endforeach
            </table>
            @if(count($linhas) > $visiveis)
                <details class="aud-mais">
                    <summary><i class="fas fa-chevron-down"></i> mais {{ count($linhas) - $visiveis }} campo(s)</summary>
                    <table class="aud-mudancas">
                        @foreach(array_slice($linhas, $visiveis) as $linha){!! $render($linha) !!}@endforeach
                    </table>
                </details>
            @endif
        @endif
    </div>
</div>
@endunless
