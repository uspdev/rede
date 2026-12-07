<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tipo atribuído a uma porta física de um switch.
 */
class PortaSwitch extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'portas_switch';

    protected $fillable = [
        'network_switch_id',
        'porta',
        'tipo_porta_switch_id',
        'user_id',
    ];

    protected $casts = [
        'porta' => 'integer',
    ];

    public function networkSwitch()
    {
        return $this->belongsTo(NetworkSwitch::class);
    }

    public function tipo()
    {
        return $this->belongsTo(TipoPortaSwitch::class, 'tipo_porta_switch_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rotuloAuditoria(): string
    {
        return 'Switch ' . ($this->networkSwitch?->hostname ?? '?') . ", porta {$this->porta}";
    }
}
