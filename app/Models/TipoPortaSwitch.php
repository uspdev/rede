<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tipo de porta de switch (ex.: Acesso, Uplink, Câmeras), com as redes da porta:
 * no máximo uma untagged e várias tagged.
 */
class TipoPortaSwitch extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'tipo_portas_switch';

    protected $fillable = [
        'nome',
        'cor',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function portas()
    {
        return $this->hasMany(PortaSwitch::class);
    }

    public function redes()
    {
        return $this->belongsToMany(Rede::class, 'rede_tipo_porta_switch')
            ->withPivot('tagged')
            ->withTimestamps()
            ->orderBy('nome');
    }

    public function getRedeUntaggedAttribute(): ?Rede
    {
        return $this->redes->first(fn ($r) => !$r->pivot->tagged);
    }

    public function getRedesTaggedAttribute()
    {
        return $this->redes->filter(fn ($r) => $r->pivot->tagged)->values();
    }

    /**
     * Resumo curto das VLANs para rótulos, ex.: "U 1076 · T 1084, 2162".
     */
    public function getVlanResumoAttribute(): string
    {
        $partes = [];
        if ($u = $this->rede_untagged) {
            $partes[] = 'U ' . ($u->vlan ?? $u->nome);
        }
        $tagged = $this->redes_tagged->map(fn ($r) => $r->vlan ?? $r->nome)->unique();
        if ($tagged->isNotEmpty()) {
            $partes[] = 'T ' . $tagged->implode(', ');
        }
        return implode(' · ', $partes);
    }

    /**
     * Grava as redes do tipo: uma untagged (opcional) e as tagged.
     */
    public function sincronizarRedes(?int $untaggedId, array $taggedIds): void
    {
        $sync = [];
        foreach ($taggedIds as $id) {
            $sync[(int) $id] = ['tagged' => true];
        }
        if ($untaggedId) {
            $sync[$untaggedId] = ['tagged' => false];
        }
        $resumo = fn () => $this->redes()->get()
            ->map(fn ($r) => $r->nome . ($r->pivot->tagged ? ' (tagged)' : ' (untagged)'))->implode(', ');
        $antes = $resumo();
        $this->redes()->sync($sync);
        \App\Support\Auditoria::registrar($this, ['redes' => $antes], ['redes' => $resumo()]);
    }
}
