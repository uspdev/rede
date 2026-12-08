<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatchPanel extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $fillable = [
        'nome',
        'rack_id',
        'qtde_portas',
        'user_id',
    ];

    public function conexoes()
    {
        return $this->hasMany(Conexao::class);
    }

    public function rack()
    {
        return $this->belongsTo(Rack::class);
    }

    public function salas()
    {
        return $this->belongsToMany(Sala::class)
                ->using(PatchPanelSala::class)
                ->withPivot('porta','user_id','tipo_porta_id','comentario','tamanho','planta_id')
                ->withTimestamps();
    }

    public function salasVinculadas()
    {
        return $this->belongsToMany(Sala::class, 'patch_panel_sala', 'patch_panel_id', 'sala_id')
                ->withPivot('porta', 'tipo_porta_id')
                ->withTimestamps();
    }

    public function getVinculoPorPorta($porta)
    {
        return $this->salasVinculadas()
                ->wherePivot('porta', $porta)
                ->first();
    }

    public function tipoPortas()
    {
        return $this->belongsToMany(TipoPorta::class, 'patch_panel_sala', 'patch_panel_id', 'tipo_porta_id')
                ->withPivot('porta', 'sala_id')
                ->withTimestamps();
    }

    public function rotuloAuditoria(): string
    {
        return 'Patch panel ' . $this->nome . ($this->rack ? ' (rack ' . $this->rack->nome . ')' : '');
    }

    // ===================== Rótulo das portas: TR1-A-2-5 =====================
    // TR - rack - patch panel - porta (a porta é a do próprio patch panel, de 1 a qtde_portas)

    /** Prefixo "TR1-A-2" (TR compacta: "TR-1"/"TR 1" → TR1, "Favo 10 - LISA" → Favo10; sem TR, começa no rack) */
    public function prefixoPortas(): string
    {
        $tr = $this->rack?->telecomRoom?->nome;
        if ($tr && preg_match('/^\s*([[:alpha:]]+)[\s\-_.]*(\d+[[:alpha:]]?)/u', $tr, $m)) {
            $tr = $m[1] . $m[2];
        } elseif ($tr) {
            $tr = preg_replace('/\s+/', '', $tr);
        }
        $rack = trim((string) $this->rack?->nome);
        $pp = trim((string) $this->nome);
        return collect([$tr, $rack !== '' ? $rack : null, $pp !== '' ? $pp : null])->filter()->implode('-');
    }

    /** "TR1-A-2-5" */
    public function rotuloPorta(?int $porta): string
    {
        return $this->prefixoPortas() . '-' . ($porta ?: '?');
    }

    /** Intervalo do patch panel: "TR1-A-2-1 a 24" */
    public function rotuloIntervalo(): string
    {
        return $this->rotuloPorta(1) . ' a ' . (int) $this->qtde_portas;
    }
}
