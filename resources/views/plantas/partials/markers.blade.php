{{--
    Marcadores de pontos (patch panel ↔ sala) sobre a planta.

    Posição: left/top em % da planta inteira.
     - ancora_icone (ou legenda livre): o x/y é o centro do ÍCONE; a legenda vai para o lado escolhido
       (direita, esquerda, acima, abaixo) ou fica solta (livre, com linha guia). Fonte, zoom e tamanho
       da tela não mexem no ícone.
     - registros antigos (ancora_icone = false): o x/y é o CENTRO do conjunto ícone + rótulo. São convertidos
       na tela de edição da planta (plantas.mark).
    Tamanho: fontsize × var(--escala-marcadores) (o multiplicador antigo, hoje sempre 1).
--}}
@include('plantas.partials.marcadores-estilo')

@foreach($markers as $marker)
    @php
        $size = $marker->fontsize ?? 12;
        $labelPosition = $marker->label_position ?? 'right';
        $nomeFormatado = $marker->rotulo;
        $tooltipText = !empty($marker->comentario) ? $nomeFormatado . ' — ' . $marker->comentario : $nomeFormatado;
        $corMarcador = optional($marker->tipoPorta)->cor ?? '#ef4444';

        // tamanho base em px, multiplicado pela escala global da planta
        $px = fn ($v) => 'calc(' . $v . 'px * var(--escala-marcadores, 1))';
        $sz = $px($size);
        $spacing = $px(max(2, round($size * 0.3)));

        $livre = $labelPosition === 'livre';
        $ancorado = $livre || $marker->ancora_icone;
        $dx = (float) ($marker->label_dx ?? 2.2);
        $dy = (float) ($marker->label_dy ?? -1.6);

        $estiloTexto = 'color: #1e293b; font-size: ' . $sz . '; line-height: 1; margin: 0; padding: 0; white-space: nowrap; font-weight: 700; pointer-events: none; text-shadow: -1px -1px 0 #fff, 1px -1px 0 #fff, -1px 1px 0 #fff, 1px 1px 0 #fff;';

        if (!$ancorado) {
            // legado: caixa ícone + rótulo centrada no x/y
            switch ($labelPosition) {
                case 'left':   $flexStyles = 'flex-direction: row-reverse;'; $textStyles = 'margin-right: ' . $spacing . ';'; break;
                case 'top':    $flexStyles = 'flex-direction: column-reverse;'; $textStyles = 'writing-mode: vertical-rl; transform: rotate(180deg); margin-bottom: ' . $spacing . ';'; break;
                case 'bottom': $flexStyles = 'flex-direction: column;'; $textStyles = 'writing-mode: vertical-rl; transform: rotate(180deg); margin-top: ' . $spacing . ';'; break;
                default:       $flexStyles = 'flex-direction: row;'; $textStyles = 'margin-left: ' . $spacing . ';'; break;
            }
        }
    @endphp

    <div class="marker-item marker-ponto ponto-marker {{ $ancorado ? 'marker-ancorado texto-vertical pos-' . $labelPosition : 'marker-legado' }}"
         data-id="{{ $marker->id }}"
         data-nome="{{ $nomeFormatado }}"
         data-tipo="{{ $marker->tipo_porta_id ?? '' }}"
         data-tipo-id="{{ $marker->tipo_porta_id ?? 0 }}"
         data-comentario="{{ $marker->comentario ?? '' }}"
         data-tamanho="{{ $marker->tamanho ?? '' }}"
         data-fontsize="{{ $size }}"
         data-label-position="{{ $labelPosition }}"
         data-labelposition="{{ $labelPosition }}"
         data-dx="{{ $dx }}"
         data-dy="{{ $dy }}"
         data-tooltip="{{ $tooltipText }}"
         @if($ancorado)
         style="left: {{ $marker->x }}%; top: {{ $marker->y }}%; cursor: pointer; z-index: 10; --fs: {{ $sz }}; --esp: {{ $spacing }};"
         @else
         style="position: absolute; left: {{ $marker->x }}%; top: {{ $marker->y }}%; transform: translate(-50%, -50%); cursor: pointer; z-index: 10; display: inline-flex; align-items: center; justify-content: center; {{ $flexStyles }}"
         @endif
         >
        @if($ancorado)
            <svg class="marker-linha" style="{{ $livre ? '' : 'display: none;' }}"><line x1="0" y1="0" x2="0" y2="0" stroke="#334155" stroke-width="1" stroke-dasharray="3 2" /></svg>
        @endif

        <svg class="marker-icone" viewBox="0 0 100 100" style="width: {{ $sz }}; height: {{ $sz }}; display: block; pointer-events: none; flex-shrink: 0;">
            <polygon points="50,15 90,85 10,85" fill="{{ $corMarcador }}" stroke="#ffffff" stroke-width="8" />
        </svg>

        @if($ancorado)
            <span class="marker-label" style="{{ $estiloTexto }} {{ $livre ? 'left: calc(var(--fs) * ' . $dx . '); top: calc(var(--fs) * ' . $dy . ');' : '' }}">{{ $nomeFormatado }}</span>
        @else
            <span class="marker-label" style="{{ $estiloTexto }} {{ $textStyles }}">{{ $nomeFormatado }}</span>
        @endif
    </div>
@endforeach
