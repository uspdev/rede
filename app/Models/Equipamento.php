<?php

namespace App\Models;

use App\Support\NetworkOps;
use Illuminate\Database\Eloquent\Model;

/**
 * Equipamento identificado pelo MAC address, com IP fixo numa rede (DHCP).
 * Desativado = sem IP e sem rede: não vai para o DHCP nem aparece como AP disponível.
 */
class Equipamento extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;


    protected $fillable = [
        'patrimonio', 'descricao', 'macaddress', 'local', 'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    protected $attributes = [
        'ativo' => true,
    ];

    /**
     * Ativo <=> tem IP: desativar tira IP e rede; ficar sem IP (ex.: alocação que falhou) desativa.
     */
    protected static function booted(): void
    {
        static::saving(function (Equipamento $e) {
            if (!$e->ativo || !$e->ip) {
                $e->ativo = false;
                $e->ip = null;
                $e->rede_id = null;
            }
        });
    }

    public function scopeAtivos($query)
    {
        return $query->where('ativo', true);
    }

    public function scopeDesativados($query)
    {
        return $query->where('ativo', false);
    }

    public function rede()
    {
        return $this->belongsTo(Rede::class);
    }

    /** Tipos do equipamento (ex.: Impressora, Câmera); pode ter vários */
    public function tipos()
    {
        return $this->belongsToMany(TipoEquipamento::class, 'equipamento_tipo_equipamento')
            ->withTimestamps()
            ->orderBy('nome');
    }

    /** Grava os tipos do equipamento e registra a mudança no log */
    public function sincronizarTipos(array $ids): void
    {
        $resumo = fn () => $this->tipos()->pluck('nome')->implode(', ');
        $antes = $resumo();
        $this->tipos()->sync(array_map('intval', $ids));
        \App\Support\Auditoria::registrar($this, ['tipos' => $antes], ['tipos' => $resumo()]);
    }

    public function files()
    {
        return $this->hasMany(File::class);
    }

    /**
     * Coloca o equipamento na rede/IP pedidos (IP vazio = próximo livre).
     * Se não for possível, fica sem rede e sem IP. Devolve o motivo, ou null se alocou.
     */
    public function alocar($redeId, ?string $ip): ?string
    {
        $aloca = NetworkOps::aloca($redeId, $ip, $this->exists && $this->rede_id == $redeId ? $this->ip : null);
        $this->rede_id = $aloca['rede'];
        $this->ip = $aloca['ip'];
        return $aloca['danger'] ?: null;
    }

    public function networkSwitch()
    {
        return $this->hasOne(NetworkSwitch::class);
    }

    public function ap()
    {
        return $this->hasOne(Ap::class);
    }

    /** Patrimônio ou, sem patrimônio, o MAC */
    public function getRotuloAttribute(): string
    {
        return $this->patrimonio ?: $this->macaddress;
    }

    public function rotuloAuditoria(): string
    {
        return $this->patrimonio ? "{$this->patrimonio} ({$this->macaddress})" : (string) $this->macaddress;
    }
}
