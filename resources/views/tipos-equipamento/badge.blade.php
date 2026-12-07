{{-- Etiqueta de um tipo de equipamento na cor dele. Parâmetro: $tipo --}}
<span class="badge" style="background-color: {{ $tipo->cor ?: '#6C757D' }}; color: #fff;">{{ $tipo->nome }}</span>
