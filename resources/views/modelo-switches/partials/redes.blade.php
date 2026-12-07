{{-- Redes onde ficam os switches do modelo; $selecionadas: ids já marcados --}}
@php
    $redesAtuais = collect(old('redes', $selecionadas ?? []))->map(fn ($id) => (int) $id);
    $rotuloRede = fn ($r) => $r->nome . ($r->vlan ? ' — VLAN ' . $r->vlan : '') . ' — ' . $r->iprede . '/' . $r->cidr;
@endphp
<div class="mb-3">
  <label class="form-label">Redes dos switches</label>
  <input type="search" class="form-control form-control-sm mb-2" id="filtro-redes" placeholder="Filtrar redes..." autocomplete="off">
  <div class="border rounded p-2" style="max-height: 220px; overflow-y: auto;" id="lista-redes">
    @foreach($redes as $r)
      <div class="form-check" data-texto="{{ mb_strtolower($rotuloRede($r)) }}">
        <input class="form-check-input" type="checkbox" name="redes[]" value="{{ $r->id }}" id="rede-{{ $r->id }}" @checked($redesAtuais->contains($r->id))>
        <label class="form-check-label" for="rede-{{ $r->id }}">{{ $rotuloRede($r) }}</label>
      </div>
    @endforeach
  </div>
  <div class="form-text text-muted small">Os switches deste modelo são escolhidos entre os equipamentos ativos destas redes (o patrimônio vira o hostname).</div>
</div>

@push('modelo-redes-js')
<script>
document.getElementById('filtro-redes').addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#lista-redes .form-check').forEach(d => {
        d.style.display = !q || d.dataset.texto.includes(q) ? '' : 'none';
    });
    // marcadas sempre à vista
    document.querySelectorAll('#lista-redes input:checked').forEach(i => i.closest('.form-check').style.display = '');
});
</script>
@endpush
