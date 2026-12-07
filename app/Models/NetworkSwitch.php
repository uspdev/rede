<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NetworkSwitch extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $fillable = [
        'equipamento_id',
        'rack_id',
        'modelo_switch_id',
        'user_id',
        /* 'tipo', */
        'ordem',
        'comentario',
    ];

    // hostname e IP vêm do equipamento: carrega junto para não fazer uma consulta por switch
    protected $with = ['equipamento'];

    /** O switch é um equipamento (MAC/IP) de uma das redes do seu modelo */
    public function equipamento()
    {
        return $this->belongsTo(Equipamento::class);
    }

    /** Hostname = patrimônio do equipamento (ou o MAC, se não tiver patrimônio) */
    public function getHostnameAttribute($valor)
    {
        return $this->equipamento?->rotulo ?? $valor;   // $valor: registros antigos do log
    }

    /** IP do equipamento (desativado fica sem IP) */
    public function getIpAttribute($valor)
    {
        return $this->equipamento ? $this->equipamento->ip : $valor;
    }

    public function conexoes()
    {
        return $this->hasMany(Conexao::class);
    }

    /** Tipos atribuídos às portas deste switch */
    public function portasSwitch()
    {
        return $this->hasMany(PortaSwitch::class);
    }

    public function rack()
    {
        return $this->belongsTo(Rack::class);
    }

    public function modeloSwitch()
    {
        return $this->belongsTo(ModeloSwitch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getQtdePortasAttribute()
    {
        return $this->modeloSwitch?->qtde_portas ?? 0;
    }

    public function rotuloAuditoria(): string
    {
        return 'Switch ' . ($this->hostname ?: '#' . $this->getKey());
    }

}
