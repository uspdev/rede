{{--
    Marcadores de salas/ambientes sobre a planta.
     - ancora_icone: o x/y é o centro do ÍCONE (alfinete); a legenda (nome) vai para o lado escolhido
       (direita, esquerda, acima, abaixo) ou fica solta (livre, com linha guia).
     - registros antigos: o x/y é o centro do conjunto ícone + nome (convertidos na tela de marcar salas).
--}}
@include('plantas.partials.marcadores-estilo')
@once
<style>
    .marker-sala { position: relative; }
    .marker-sala.marker-ancorado { position: absolute; }
    /* balão com a descrição */
    .marker-sala::after {
        content: attr(data-tooltip); position: absolute; bottom: 125%; left: 50%; transform: translateX(-50%);
        background-color: #0f172a; color: #ffffff; padding: 6px 12px; border-radius: 6px;
        font-size: 13px; font-weight: 500; line-height: 1.4; text-align: center; white-space: normal; max-width: 220px; width: max-content;
        opacity: 0; visibility: hidden; transition: opacity 0.2s ease-in-out, visibility 0.2s ease-in-out; pointer-events: none;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.15), 0 2px 4px -1px rgba(0, 0, 0, 0.06); z-index: 30;
    }
    .marker-sala.marker-ancorado::after { bottom: calc(var(--fs) * 0.8); }
    .marker-sala[data-tooltip=""]::after, .marker-sala[data-tooltip=""]::before { display: none !important; }
    .marker-sala::before {
        content: ''; position: absolute; bottom: 110%; left: 50%; transform: translateX(-50%);
        border-width: 5px 5px 0 5px; border-style: solid; border-color: #0f172a transparent transparent transparent;
        opacity: 0; visibility: hidden; transition: opacity 0.2s ease-in-out, visibility 0.2s ease-in-out; pointer-events: none; z-index: 30;
    }
    .marker-sala.marker-ancorado::before { bottom: calc(var(--fs) * 0.8 - 5px); }
    .marker-sala:hover::after, .marker-sala:hover::before { opacity: 1; visibility: visible; }
</style>
@endonce

@foreach($salas as $sala)
    @php
        $size = $sala->fontsize ?? 12;
        $sz = 'calc(' . $size . 'px * var(--escala-marcadores, 1))';
        $esp = 'calc(' . max(1, round($size * 0.15)) . 'px * var(--escala-marcadores, 1))';
        $pos = $sala->label_position ?: 'right';
        $livre = $pos === 'livre';
        $ancorado = (bool) $sala->ancora_icone;
        $dx = (float) ($sala->label_dx ?? 2.2);
        $dy = (float) ($sala->label_dy ?? -1.6);
        $estiloTexto = 'color: #1e293b; font-size: ' . $sz . '; line-height: 1; white-space: nowrap; font-weight: 700; pointer-events: none; text-shadow: -1px -1px 0 #fff, 1px -1px 0 #fff, -1px 1px 0 #fff, 1px 1px 0 #fff;';
    @endphp

    <div class="marker-item marker-sala {{ $ancorado ? 'marker-ancorado pos-' . $pos : 'marker-legado' }}"
         data-id="{{ $sala->id }}"
         data-nome="{{ $sala->nome }}"
         data-fontsize="{{ $size }}"
         data-descricao="{{ $sala->descricao ?? '' }}"
         data-tooltip="{{ $sala->descricao ?? '' }}"
         data-labelposition="{{ $pos }}"
         data-dx="{{ $dx }}"
         data-dy="{{ $dy }}"
         @if($ancorado)
         style="left: {{ $sala->x }}%; top: {{ $sala->y }}%; cursor: pointer; z-index: 10; --fs: {{ $sz }}; --esp: {{ $esp }};"
         @else
         style="position: absolute; left: {{ $sala->x }}%; top: {{ $sala->y }}%; transform: translate(-50%, -50%); cursor: pointer; z-index: 10; display: inline-flex; align-items: center; gap: 2px;"
         @endif
         >
        @if($ancorado)
            <svg class="marker-linha" style="{{ $livre ? '' : 'display: none;' }}"><line x1="0" y1="0" x2="0" y2="0" stroke="#334155" stroke-width="1" stroke-dasharray="3 2" /></svg>
        @endif

        <!-- Ícone Pin -->
        <svg class="marker-icone" viewBox="0 0 24 24" fill="#2563eb" stroke="#ffffff" stroke-width="2" style="width: {{ $sz }}; height: {{ $sz }}; display: block; pointer-events: none; flex-shrink: 0;">
            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5-2.5z"/>
        </svg>

        <!-- Nome da Sala -->
        <span class="marker-label" style="{{ $estiloTexto }} {{ $ancorado && $livre ? 'left: calc(var(--fs) * ' . $dx . '); top: calc(var(--fs) * ' . $dy . ');' : '' }}">{{ $sala->nome }}</span>
    </div>
@endforeach
